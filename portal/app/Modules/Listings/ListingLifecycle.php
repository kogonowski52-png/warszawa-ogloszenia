<?php

namespace App\Modules\Listings;

use App\Modules\Companies\CompanyAccess;
use App\Modules\GuestPublications\GuestOwner;
use App\Modules\GuestPublications\GuestSettings;
use App\Modules\Monetization\Credits;
use App\Modules\Monetization\Promotions;
use App\Modules\Notifications\ListingNotices;
use App\Modules\Search\SearchIndex;
use App\Modules\Search\SearchText;
use App\Modules\ServiceRequests\RequestEditor;
use App\Modules\Users\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class ListingLifecycle
{
    public const OWNER_ACTIONS = [
        'publish' => 'Opublikuj', 'withdraw' => 'Wycofaj z moderacji', 'pause' => 'Wstrzymaj',
        'reserve' => 'Zarezerwuj', 'unreserve' => 'Cofnij rezerwację', 'complete' => 'Zakończ',
        'resume' => 'Wznów', 'renew' => 'Odnów', 'archive' => 'Archiwizuj', 'delete' => 'Usuń',
    ];

    public function __construct(private ListingInput $input, private PublicationRules $rules) {}

    /** @return list<string> */
    public static function actions(Listing $listing): array
    {
        return match ($listing->status) {
            'approved' => ['publish', 'withdraw', 'archive'],
            'published' => ['pause', 'reserve', 'complete', 'archive'],
            'reserved' => ['pause', 'unreserve', 'complete', 'archive'],
            'paused' => $listing->guest_owner_id && $listing->draft_data === null && $listing->expires_at?->isFuture()
                ? ['resume', 'renew', 'complete', 'archive'] : ['renew', 'complete', 'archive'],
            'expired' => ['renew', 'archive', 'delete'],
            'completed' => ['renew', 'archive', 'delete'],
            'awaiting_moderation' => ['withdraw'],
            'draft', 'awaiting_payment', 'needs_changes', 'rejected' => ['archive', 'delete'],
            'archived' => ['renew', 'delete'],
            default => [],
        };
    }

    public function submit(Listing $listing, User|GuestOwner $actor, int $version): Listing
    {
        return ListingLocks::change($listing, $actor, function (Listing $current, User|GuestOwner $owner) use ($version): Listing {
            PaidListingControl::guard($current);
            if (in_array($current->status, ['awaiting_moderation', 'approved', ...Listing::ACTIVE], true)) {
                return $current;
            }
            if (! in_array($current->status, Listing::EDITABLE, true) || $current->progress < 9 || $current->edit_version !== $version) {
                throw ValidationException::withMessages(['status' => 'Ukończ aktualną wersję kreatora przed wysłaniem.']);
            }
            $this->prepareSubmission($current, $owner);

            return $current;
        });
    }

    public function ownerAction(Listing $listing, User|GuestOwner $actor, string $action): Listing
    {
        return ListingLocks::change($listing, $actor, function (Listing $current, User|GuestOwner $owner) use ($action): Listing {
            PaidListingControl::guard($current);
            if (! in_array($action, self::actions($current), true)) {
                throw ValidationException::withMessages(['action' => 'Operacja jest niedostępna przy bieżącym statusie.']);
            }
            if ($action === 'publish') {
                $this->publish($current, $owner, $current->owner_id);

                return $current;
            }
            if ($action === 'renew') {
                $current->publication_intent = 'renewal';
                $policy = $this->rules->evaluate($current, $owner, true)['policy'];
                $cycles = DB::table('listing_events')->where('listing_id', $current->id)->where('action', 'renew')->count();
                if ($cycles >= $policy['renewals']) {
                    throw ValidationException::withMessages(['action' => 'Wykorzystano limit odnowień tej oferty.']);
                }
                $this->validateForPublication($current, $owner, $policy);
                self::event($current, 'paused', 'renew', $current->owner_id);
                $this->prepareSubmission($current, $owner);

                return $current;
            }

            if ($action === 'resume') {
                app(PaidListingControl::class)->continuation($current, $owner);
                $this->validateForPublication($current, $owner, $this->rules->evaluate($current, $owner, true)['policy'], true);
            }
            $target = match ($action) {
                'withdraw' => 'draft',
                'pause' => 'paused',
                'reserve' => 'reserved',
                'unreserve', 'resume' => 'published',
                'complete' => 'completed',
                'archive' => 'archived',
                'delete' => 'deleted',
                default => throw new \LogicException('Nieznana operacja ogłoszenia.'),
            };
            if (in_array($target, Listing::ACTIVE, true) && (! $current->expires_at || $current->expires_at->isPast())) {
                throw ValidationException::withMessages(['action' => 'Okres publikacji dobiegł końca.']);
            }
            if ($target === 'deleted') {
                DB::table('listing_images')->where('listing_id', $current->id)->whereNull('deleted_at')->update(['deleted_at' => now()]);
                $current->forceFill(['cover_image_id' => null, 'phone_cipher' => null, 'draft_data' => null, 'guest_contact_name' => null]);
            }
            if (in_array($target, ['archived', 'deleted'], true)) {
                $current->archive_reason = 'Decyzja właściciela';
            }
            self::event($current, $target, $action, $current->owner_id, $current->archive_reason);

            return $current;
        });
    }

    public function publishForCompany(string $company, string $offer, User $actor): void
    {
        DB::transaction(function () use ($company, $offer, $actor): void {
            $site = CompanyAccess::site($company, $actor, 'listings', lock: true);
            abort_unless($site->state === 'published' && $actor->isAvailable() && $actor->email_verified_at, 403);
            $listing = Listing::query()->where('public_id', $offer)->where(['owner_id' => $site->owner_id, 'company_site_id' => $site->id])
                ->firstOrFail();
            ListingLocks::change($listing, null, function (Listing $current, User|GuestOwner $owner) use ($actor, $site): void {
                abort_unless($current->status === 'approved' && $current->company_site_id === (int) $site->id, 409);
                $this->publish($current, $owner, $actor->id);
            });
        }, 3);
    }

    public static function canReviewStatus(string $decision, string $status): bool
    {
        $allowed = match ($decision) {
            'suspend' => [...Listing::ACTIVE, 'approved'],
            'archive' => ['completed', 'expired', 'rejected'],
            default => ['awaiting_moderation'],
        };

        return in_array($status, $allowed, true);
    }

    public static function reviewVersion(Listing $listing): string
    {
        return $listing->status.'|'.$listing->edit_version.'|'.$listing->getRawOriginal('updated_at');
    }

    public function review(Listing $listing, User $actor, string $decision, string $reason, ?string $note, ?string $expectedVersion = null): Listing
    {
        return ListingLocks::change($listing, null, function (Listing $current, User|GuestOwner $owner) use ($actor, $decision, $reason, $note, $expectedVersion): Listing {
            $reviewer = User::query()->findOrFail($actor->id);
            abort_unless($reviewer->id !== $current->owner_id && $reviewer->isAvailable()
                && $reviewer->auth_version === $actor->auth_version && $reviewer->hasPermission('listings.review'), 403);
            $target = match ($decision) {
                'approve' => 'approved', 'changes' => 'needs_changes', 'reject' => 'rejected', 'suspend' => 'paused', 'archive' => 'archived',
                default => throw new \LogicException('Nieznana decyzja.'),
            };
            if (! self::canReviewStatus($decision, $current->status) || ($expectedVersion !== null && $expectedVersion !== self::reviewVersion($current))) {
                throw ValidationException::withMessages(['decision' => 'Status zmienił się przed zapisem decyzji.']);
            }
            $control = PaidListingControl::state($current->id);
            if ($control?->review_required && $decision === 'approve') {
                $target = 'paused';
                DB::table('listing_admin_controls')->where('listing_id', $current->id)->update([
                    'review_required' => false, 'changed_by' => $reviewer->id, 'updated_at' => now(),
                ]);
            }
            if ($decision === 'suspend' && $current->published_at !== null) {
                PaidListingControl::hold($current, $reviewer, 'suspended', $reason);
                $current->edit_version++;
                self::event($current, 'paused', 'review.suspend', $reviewer->id, $reason, $note);

                return $current;
            }
            if ($decision === 'archive') {
                $current->archive_reason = $reason;
            } else {
                $current->moderation_status = match ($decision) {
                    'approve' => 'approved', 'changes' => 'changes', 'reject', 'suspend' => 'rejected',
                };
                $current->decision_reason = $reason;
            }
            self::event($current, $target, 'review.'.$decision, $reviewer->id, $reason, $note);

            return $current;
        });
    }

    private function prepareSubmission(Listing $listing, User|GuestOwner $owner): void
    {
        $quote = $this->rules->evaluate($listing, $owner, true);
        $this->validateForPublication($listing, $owner, $quote['policy']);
        if ($quote['result'] === 'payment') {
            if ($listing->status !== 'awaiting_payment') {
                self::event($listing, 'awaiting_payment', 'payment.required', $listing->owner_id, PublicationRules::label('payment'));
            }

            return;
        }
        if (! in_array($quote['result'], ['free', 'grant'], true)) {
            throw ValidationException::withMessages(['publication' => PublicationRules::label($quote['result'])]);
        }

        $snapshot = $listing->working();
        if ($owner instanceof GuestOwner) {
            $content = $snapshot['title'].' '.$snapshot['description'];
            if (RequestEditor::containsContact($content)) {
                throw ValidationException::withMessages(['description' => 'Podaj dane kontaktowe w przeznaczonych do tego polach.']);
            }
            $digest = hash('sha256', SearchText::fold($content));
            if (Listing::query()->where(['guest_owner_id' => $owner->id, 'guest_content_digest' => $digest])
                ->whereKeyNot($listing->id)->whereNotIn('status', ['archived', 'deleted', 'expired', 'completed'])->exists()) {
                throw ValidationException::withMessages(['publication' => 'Takie ogłoszenie znajduje się już w Twoich publikacjach.']);
            }
            $listing->forceFill(['guest_content_digest' => $digest]);
        }
        $snapshot['phone_shared'] = ! empty($snapshot['phone_cipher']);
        unset($snapshot['phone_cipher']);
        $snapshot['image_ids'] = $listing->images()->pluck('id')->all();
        $number = (int) DB::table('listing_revisions')->where('listing_id', $listing->id)->max('revision');
        DB::table('listing_revisions')->insert([
            'listing_id' => $listing->id, 'actor_id' => $listing->owner_id, 'revision' => $number + 1,
            'snapshot' => json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), 'created_at' => now(),
        ]);
        $risk = DB::table('listing_reports')->join('listings', 'listings.id', '=', 'listing_reports.listing_id')
            ->where($owner instanceof GuestOwner ? 'listings.guest_owner_id' : 'listings.owner_id', $owner->id)->where('listing_reports.status', 'resolved')
            ->where('listing_reports.updated_at', '>=', now()->subDays(90))->exists();
        $review = $quote['policy']['moderated'] || $risk || $listing->published_at !== null;
        $listing->moderation_status = $review ? 'pending' : 'automatic';
        $listing->decision_reason = null;
        self::event($listing, $review ? 'awaiting_moderation' : 'approved', 'submit', $listing->owner_id);
        if (! $review) {
            $this->publish($listing, $owner, $listing->owner_id);
        }
    }

    private function publish(Listing $listing, User|GuestOwner $owner, ?int $actor): void
    {
        PaidListingControl::guard($listing);
        $quote = $this->rules->evaluate($listing, $owner, true);
        if (! in_array($quote['result'], ['free', 'grant'], true)) {
            throw ValidationException::withMessages(['publication' => PublicationRules::label($quote['result'])]);
        }
        if ($listing->moderation_status === 'automatic' && $quote['policy']['moderated']) {
            throw ValidationException::withMessages(['publication' => 'Zmieniły się wymogi moderacji. Wycofaj i prześlij ogłoszenie ponownie.']);
        }
        $this->validateForPublication($listing, $owner, $quote['policy']);

        $data = $listing->working();
        $public = array_intersect_key($data, array_flip(['category_id', 'kind', 'title', 'description', 'product_condition', 'price_mode',
            'price_grosze', 'price_to_grosze', 'parameters', 'location_id', 'postal_code', 'latitude', 'longitude', 'visibility', 'phone_cipher', 'company_id', 'guest_contact_name']));
        $until = now()->addDays((int) $quote['policy']['duration']);
        $slug = Str::limit(Str::slug($data['title']), 160, '') ?: 'ogloszenie';
        $listing->forceFill($public + [
            'slug' => rtrim($slug, '-'), 'published_at' => now(), 'expires_at' => $until,
            'draft_data' => null, 'progress' => 9,
        ]);
        if ($quote['grant'] !== null) {
            DB::table('listing_publication_grants')->where('id', $quote['grant'])->whereNull('consumed_at')->update(['consumed_at' => now()]);
        }
        $use = $quote['credit'] && $actor !== null ? Credits::consume($quote['credit'], $actor, $listing->id, Credits::company($listing, $owner->id)) : null;
        DB::table('listing_publications')->insert(GuestOwner::key($owner, 'user_id') + [
            'listing_id' => $listing->id, 'policy_category_id' => $quote['policy']['scope'],
            'revision_id' => DB::table('listing_revisions')->where('listing_id', $listing->id)->max('id'),
            'grant_id' => $quote['grant'], 'credit_use_id' => $use, 'purpose' => $listing->publication_intent ?? 'publication',
            'kind' => $data['kind'], 'created_at' => now(), 'expires_at' => $until,
        ]);
        self::event($listing, 'published', 'publish', $actor);
        app(SearchIndex::class)->refresh([$listing]);
    }

    /** @param array<string, mixed> $policy */
    public function validateForPublication(Listing $listing, User|GuestOwner $owner, array $policy, bool $fresh = false): void
    {
        $data = $listing->working();
        if ($owner instanceof GuestOwner && ($listing->guest_verified_at === null || $listing->guest_terms_version !== GuestSettings::TERMS)) {
            throw ValidationException::withMessages(['publication' => 'Potwierdź własność adresu i obowiązujący regulamin.']);
        }
        $input = $this->input->toForm($data, $fresh);
        $input['parameters'] = array_intersect_key($input['parameters'] ?? [], app(CategoryRules::class)->definitions((int) $data['category_id'], fresh: $fresh));
        foreach ([1, 2, 3, 5, 6] as $step) {
            $this->input->validate($step, $input, $data, $owner, $fresh);
        }
        $photos = $listing->images()->count();
        if ($photos < $policy['min_photos'] || $photos > $policy['photos'] || $listing->images()->sum('bytes') > $policy['max_bytes']) {
            throw ValidationException::withMessages(['images' => 'Zdjęcia nie mieszczą się w aktualnym limicie kategorii.']);
        }
    }

    public static function event(Listing $listing, string $status, string $action, ?int $actor = null, ?string $reason = null, ?string $note = null, ?string $key = null): void
    {
        $previous = $listing->status;
        $listing->status = $status;
        $listing->save();
        $event = DB::table('listing_events')->insertGetId([
            'listing_id' => $listing->id, 'actor_id' => $actor, 'action' => $action, 'old_status' => $previous,
            'new_status' => $status, 'reason' => $reason, 'internal_note' => $note, 'event_key' => $key, 'created_at' => now(),
        ]);
        app(ListingNotices::class)->changed($listing, $event, $previous, $action);
        if ($actor === null && $listing->guest_owner_id !== null) {
            GuestOwner::audit($listing->guest_owner_id, 'listing.'.$action, 'listing:'.$listing->id);
        }
        if ($listing->published_at || in_array($status, ['published', 'rejected', 'needs_changes'], true)) {
            Promotions::listingChanged($listing);
        }
    }
}
