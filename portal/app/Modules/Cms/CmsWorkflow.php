<?php

namespace App\Modules\Cms;

use App\Modules\Users\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use stdClass;

final class CmsWorkflow
{
    private const SEO = ['slug', 'meta_title', 'meta_description', 'canonical', 'robots', 'keywords', 'og_title', 'og_description', 'share_image'];

    public function create(User $actor, string $type, array $data, array $provenance = ['origin' => 'manual']): stdClass
    {
        Gate::forUser($actor)->authorize('cms.author');
        $demo = config('portal.demo') && $provenance['origin'] === 'demo';
        abort_unless(isset(Cms::TYPES[$type]) && ($type !== 'sponsored' || $provenance['origin'] === 'sponsored' || $demo), 422);
        $body = CmsData::from($data, $type, ['provenance' => $provenance, 'demo' => $demo], $actor->can('cms.seo'));

        return DB::transaction(function () use ($actor, $type, $body): stdClass {
            $identifier = (string) Str::ulid();
            DB::table('cms_entries')->insert(['public_id' => $identifier, 'type' => $type, 'owner_id' => $actor->id,
                'draft_title' => $body['title'], 'created_at' => now(), 'updated_at' => now()]);

            return $this->write(Cms::entry($identifier, true), $body, $actor, 'Utworzenie szkicu');
        }, 3);
    }

    public function save(User $actor, string $identifier, int $version, array $data, string $reason = ''): stdClass
    {
        return DB::transaction(function () use ($actor, $identifier, $version, $data, $reason): stdClass {
            $entry = Cms::entry($identifier, true);
            $seoOnly = $actor->can('cms.seo') && ! $actor->can('cms.edit')
                && ! ($actor->can('cms.author') && $actor->id === (int) $entry->owner_id);
            if ($seoOnly) {
                $data = Arr::only($data, self::SEO);
            } else {
                Cms::editAccess($actor, $entry);
            }
            $this->assertVersion($entry, $version);
            abort_if($entry->state === 'archived', 409, 'Wznów zarchiwizowany dokument przed edycją.');
            $previous = Cms::decode(Cms::revision($entry)->body);
            if (! empty($previous['sensitive']) && ! $actor->can('cms.legal')) {
                $data['sensitive'] = true;
            }
            $body = CmsData::from($data, $entry->type, $previous, $actor->can('cms.seo'));
            if ($body == $previous) {
                return $entry;
            }

            return $this->write($entry, $body, $actor, $reason);
        }, 3);
    }

    public function restore(User $actor, string $identifier, int $version, int $source, string $reason): stdClass
    {
        return DB::transaction(function () use ($actor, $identifier, $version, $source, $reason): stdClass {
            $entry = Cms::entry($identifier, true);
            Cms::editAccess($actor, $entry);
            $this->assertVersion($entry, $version);
            abort_if($entry->state === 'archived', 409);
            $body = Cms::decode(Cms::revision($entry, $source)->body);
            $body = CmsData::from([], $entry->type, $body, $actor->can('cms.seo'));

            return $this->write($entry, $body, $actor, 'Przywrócenie wersji '.$source.' · '.$reason);
        }, 3);
    }

    private function write(stdClass $entry, array $body, User $actor, string $reason): stdClass
    {
        $media = CmsData::media($body);
        $images = DB::table('portal_media')->whereIn('public_id', $media)->whereNull('removed_at')->orderBy('id')->sharedLock()->pluck('id');
        if ($images->count() !== count($media)) {
            throw ValidationException::withMessages(['cover' => 'Co najmniej jedna z wybranych grafik jest niedostępna.']);
        }
        $entry->version++;
        $revision = DB::table('cms_versions')->insertGetId(['entry_id' => $entry->id, 'number' => $entry->version,
            'actor_id' => $actor->id, 'body' => Cms::json($body), 'reason' => mb_substr($reason, 0, 250), 'created_at' => now()]);
        if ($images->isNotEmpty()) {
            DB::table('cms_version_media')->insert($images->map(fn (int $id) => ['version_id' => $revision, 'media_id' => $id])->all());
        }
        DB::table('cms_entries')->where('id', $entry->id)->update([
            'state' => 'draft', 'version' => $entry->version, 'draft_title' => $body['title'], 'reviewed_by' => null, 'legal_by' => null,
            'scheduled_at' => null, 'scheduled_version' => null, 'updated_at' => now(),
        ]);
        Cms::audit('revision.saved', $entry, $actor, $reason);

        return Cms::entry($entry->public_id);
    }

    public function change(User $actor, string $identifier, int $version, string $action, string $reason = '', ?CarbonImmutable $at = null): void
    {
        try {
            DB::transaction(function () use ($actor, $identifier, $version, $action, $reason, $at): void {
                $entry = Cms::entry($identifier, true);
                Cms::readAccess($actor, $entry);
                $this->assertVersion($entry, $version);
                $revision = Cms::revision($entry);
                $body = Cms::decode($revision->body);
                $sensitive = $entry->type === 'legal' || ! empty($body['sensitive']);
                $values = match ($action) {
                    'submit' => $this->submit($actor, $entry, $body),
                    'changes' => $this->review($actor, $entry, $sensitive, false, $reason),
                    'approve' => $this->review($actor, $entry, $sensitive, true, $reason),
                    'legal' => $this->legal($actor, $entry, $sensitive, $reason),
                    'schedule', 'publish' => $this->release($actor, $entry, $revision, $body, $sensitive, $action, $at),
                    'pause', 'archive', 'reopen' => $this->hide($actor, $entry, $action, $reason),
                    'note' => $this->note($actor, $entry, $reason),
                    default => abort(404),
                };
                DB::table('cms_entries')->where('id', $entry->id)->update($values + ['updated_at' => now()]);
                $event = Cms::audit('workflow.'.$action, $entry, $actor, $reason);
                if (isset($values['state'])) {
                    Cms::notify($entry, $event, Cms::STATES[$values['state']], $actor->id);
                }
            }, 3);
        } catch (QueryException $error) {
            if (($error->errorInfo[1] ?? null) === 1062) {
                throw ValidationException::withMessages(['slug' => 'Adres lub numer wersji dokumentu jest już używany.']);
            }

            throw $error;
        }
    }

    private function submit(User $actor, stdClass $entry, array $body): array
    {
        Cms::editAccess($actor, $entry);
        abort_unless(in_array($entry->state, ['draft', 'changes'], true), 409);
        CmsData::assertPublishable($entry->type, $body);

        return ['state' => 'review'];
    }

    private function review(User $actor, stdClass $entry, bool $sensitive, bool $approve, string $reason): array
    {
        Gate::forUser($actor)->authorize('cms.review');
        abort_unless($entry->state === 'review', 409);
        abort_if($sensitive && $actor->id === (int) $entry->owner_id, 403);
        if (! $approve && $reason === '') {
            throw ValidationException::withMessages(['reason' => 'Podaj redakcyjny powód odesłania do poprawy.']);
        }

        return ['state' => $approve ? 'approved' : 'changes', 'reviewed_by' => $approve ? $actor->id : null, 'legal_by' => null];
    }

    private function legal(User $actor, stdClass $entry, bool $sensitive, string $reason): array
    {
        Gate::forUser($actor)->authorize('cms.legal');
        abort_unless($entry->state === 'approved' && $sensitive && $entry->reviewed_by !== null, 409);
        abort_if(in_array($actor->id, [(int) $entry->owner_id, (int) $entry->reviewed_by], true), 403);
        if ($reason === '') {
            throw ValidationException::withMessages(['reason' => 'Zapisz podstawę odrębnej akceptacji.']);
        }

        return ['legal_by' => $actor->id];
    }

    private function release(User $actor, stdClass $entry, stdClass $revision, array $body, bool $sensitive, string $action, ?CarbonImmutable $at): array
    {
        Gate::forUser($actor)->authorize('cms.publish');
        abort_unless(in_array($entry->state, ['approved', 'scheduled'], true), 409);
        abort_if($entry->reviewed_by === null || ($sensitive && $entry->legal_by === null), 403);
        CmsData::assertPublishable($entry->type, $body);
        if ($action === 'schedule') {
            if ($at === null || ! $at->isFuture()) {
                throw ValidationException::withMessages(['at' => 'Zaplanuj publikację na przyszły termin.']);
            }
            if ($entry->type === 'legal' && $at->toDateTimeString() < $body['legal']['effective_utc']) {
                throw ValidationException::withMessages(['at' => 'Termin musi uwzględniać datę obowiązywania dokumentu.']);
            }

            return ['state' => 'scheduled', 'scheduled_at' => $at, 'scheduled_version' => $entry->version];
        }

        return $this->publish($entry, $revision, $body);
    }

    private function hide(User $actor, stdClass $entry, string $action, string $reason): array
    {
        Gate::forUser($actor)->authorize('cms.publish');
        if ($reason === '') {
            throw ValidationException::withMessages(['reason' => 'Wpisz powód decyzji.']);
        }
        $state = match ($action) {
            'reopen' => 'draft', 'archive' => 'archived', default => 'paused',
        };
        DB::table('cms_publications')->where('entry_id', $entry->id)->delete();

        return ['state' => $state, 'scheduled_at' => null, 'scheduled_version' => null, 'reviewed_by' => null, 'legal_by' => null];
    }

    private function note(User $actor, stdClass $entry, string $reason): array
    {
        Cms::editAccess($actor, $entry);
        abort_if($reason === '', 422, 'Podaj treść notatki.');

        return [];
    }

    private function assertVersion(stdClass $entry, int $version): void
    {
        if ((int) $entry->version !== $version) {
            throw ValidationException::withMessages(['version' => 'Szkic ma nowszą wersję. Otwórz aktualny zapis przed zmianą.']);
        }
    }

    private function publish(stdClass $entry, stdClass $revision, array $body): array
    {
        $demo = ! empty($body['demo']);
        abort_if($demo && ! config('portal.demo'), 409);
        $sponsorship = $entry->type === 'sponsored' && ! $demo ? CmsSponsored::assertPaid($entry) : [];
        if ($entry->type === 'legal') {
            $this->publishLegal($entry, $revision, $body['legal']);
        }
        $section = Cms::TYPES[$entry->type][1];
        $address = ['section' => $section, 'slug' => $body['slug']];
        if (DB::table('cms_redirects')->where($address)->where('entry_id', '<>', $entry->id)->exists()) {
            throw ValidationException::withMessages(['slug' => 'Ten adres jest powiązany z innym materiałem.']);
        }
        $projection = DB::table('cms_publications')->where('entry_id', $entry->id);
        $old = (clone $projection)->lockForUpdate()->first();
        if ($old && $old->slug !== $body['slug']) {
            DB::table('cms_redirects')->updateOrInsert(['section' => $old->section, 'slug' => $old->slug], ['entry_id' => $entry->id]);
        }
        $digest = hash('sha256', Cms::json(Arr::only($body, ['title', 'subtitle', 'lead', 'blocks', 'cover', 'event', 'legal'])));
        $first = $entry->published_at ?? now();
        $featureDays = (int) ($sponsorship['featured_days'] ?? 0);
        $media = empty($body['cover']) ? null : DB::table('portal_media')->where('public_id', $body['cover'])->whereNull('removed_at')->value('id');
        DB::table('cms_publications')->updateOrInsert(['entry_id' => $entry->id], $address + [
            'revision_id' => $revision->id, 'type' => $entry->type, 'title' => $body['title'], 'summary' => $body['lead'],
            'search_text' => CmsData::text($body), 'content_digest' => $digest,
            'featured' => $entry->type === 'sponsored' ? $featureDays > 0 : (bool) ($body['featured'] ?? false),
            'featured_until' => $featureDays > 0 ? CarbonImmutable::parse($first, 'UTC')->addDays($featureDays) : null,
            'is_demo' => $demo,
            'category_id' => $body['category_id'] ?? null, 'location_id' => $body['location_id'] ?? null,
            'author_id' => $body['author_id'] ?? null, 'cover_id' => $media,
            'is_indexable' => empty($body['demo']) && ($body['robots'] ?? 'index') === 'index',
            'ads_allowed' => ! empty($body['ads']) && empty($body['sensitive']) && empty($body['demo'])
                && ! in_array($entry->type, ['legal', 'help', 'sponsored'], true),
            'event_state' => $body['event']['state'] ?? null, 'event_starts' => $body['event']['starts_utc'] ?? null,
            'event_ends' => $body['event']['ends_utc'] ?? null,
            'first_published_at' => $first, 'updated_content_at' => $old && $old->content_digest === $digest ? $old->updated_content_at : now(),
        ]);
        DB::table('cms_publication_tags')->where('entry_id', $entry->id)->delete();
        if (! empty($body['tags'])) {
            DB::table('cms_publication_tags')->insert(array_map(fn ($tag) => ['entry_id' => $entry->id, 'tag_id' => $tag], $body['tags']));
        }

        return ['state' => 'published', 'published_at' => $first, 'scheduled_at' => null, 'scheduled_version' => null];
    }

    private function publishLegal(stdClass $entry, stdClass $revision, array $legal): void
    {
        if ($legal['effective_utc'] > now()->toDateTimeString()) {
            throw ValidationException::withMessages(['legal.effective' => 'Dokument można opublikować od daty obowiązywania.']);
        }
        DB::table('cms_legal_editions')->insertOrIgnore([
            'document' => $legal['document'], 'version_label' => $legal['version'], 'entry_id' => $entry->id,
            'revision_id' => $revision->id, 'effective_at' => $legal['effective_utc'], 'approved_by' => $entry->legal_by, 'approved_at' => now(),
        ]);
        $edition = DB::table('cms_legal_editions')->where(['document' => $legal['document'], 'version_label' => $legal['version']])->first();
        if (! $edition || (int) $edition->revision_id !== (int) $revision->id) {
            throw ValidationException::withMessages(['legal.version' => 'Każda zatwierdzona wersja prawna musi mieć własny numer.']);
        }
    }

    public function tick(int|float $deadline): void
    {
        $due = DB::table('cms_entries')->where('state', 'scheduled')->where('scheduled_at', '<=', now())
            ->orderBy('scheduled_at')->orderBy('id')->limit(12)->pluck('public_id');
        foreach ($due as $identifier) {
            if (hrtime(true) >= $deadline) {
                return;
            }
            try {
                DB::transaction(function () use ($identifier): void {
                    $entry = Cms::entry($identifier, true);
                    if ($entry->state !== 'scheduled' || $entry->scheduled_at > now()->toDateTimeString()
                        || $entry->version !== $entry->scheduled_version) {
                        return;
                    }
                    $revision = Cms::revision($entry);
                    $body = Cms::decode($revision->body);
                    CmsData::assertPublishable($entry->type, $body);
                    DB::table('cms_entries')->where('id', $entry->id)->update($this->publish($entry, $revision, $body) + ['updated_at' => now()]);
                    $event = Cms::audit('workflow.cron', $entry);
                    Cms::notify($entry, $event, Cms::STATES['published']);
                }, 3);
            } catch (ValidationException $error) {
                DB::table('cms_entries')->where(['public_id' => $identifier, 'state' => 'scheduled'])
                    ->where('scheduled_at', '<=', now())->update(['state' => 'approved', 'scheduled_at' => null, 'scheduled_version' => null]);
                Cms::audit('schedule.review', Cms::entry($identifier), detail: $error->getMessage());
            }
        }
    }
}
