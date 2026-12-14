<?php

namespace App\Modules\Listings;

use App\Modules\Users\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class ListingDrafts
{
    public function __construct(private ListingInput $input, private CategoryRules $categories) {}

    /** @param array<string, mixed> $fields */
    public function create(User $actor, array $fields, string $key, int $progress = 2): Listing
    {
        return DB::transaction(static function () use ($actor, $fields, $key, $progress): Listing {
            $owner = User::query()->lockForUpdate()->findOrFail($actor->id);
            abort_unless($owner->isAvailable() && $owner->email_verified_at !== null && $owner->auth_version === $actor->auth_version, 403);
            $existing = Listing::query()->where(['owner_id' => $owner->id, 'creation_key' => $key])->first();
            if ($existing) {
                return $existing;
            }
            if (Listing::query()->where('owner_id', $owner->id)->whereIn('status', ['draft', 'needs_changes', 'rejected', 'awaiting_payment'])->count() >= 120) {
                throw ValidationException::withMessages(['category_id' => 'Osiągnięto limit zapisanych szkiców.']);
            }

            return Listing::forceCreate([
                'public_id' => (string) Str::ulid(), 'owner_id' => $owner->id, 'category_id' => $fields['category_id'],
                'kind' => $fields['kind'], 'title' => '', 'description' => '', 'status' => 'draft',
                'draft_data' => $fields, 'progress' => $progress, 'creation_key' => $key,
            ]);
        }, 3);
    }

    /** @param array<string, mixed> $fields */
    public function save(Listing $listing, User $actor, int $step, int $version, array $fields): Listing
    {
        return ListingLocks::change($listing, $actor, function (Listing $current, User $owner) use ($step, $version, $fields): Listing {
            PaidListingControl::guard($current);
            $this->assertEditable($current);
            if ($current->edit_version !== $version || $step > $this->progress($current)) {
                throw ValidationException::withMessages(['version' => 'Szkic zmienił się w innym widoku. Odśwież formularz i zachowaj najnowsze dane.']);
            }

            $previous = $current->working();
            $changes = $this->input->validate($step, $fields, $previous, $owner);
            $progress = max($current->progress, $step + 1);
            if ($step === 1 && ((int) $previous['category_id'] !== $changes['category_id'] || $previous['kind'] !== $changes['kind'])) {
                foreach (['parameters', 'price_mode', 'price_grosze', 'price_to_grosze', 'variant'] as $name) {
                    unset($previous[$name]);
                }
                $progress = 2;
            }
            if ($step === 4) {
                $policy = $this->categories->forListing($current, $owner);
                if ($current->images()->count() < $policy['min_photos']) {
                    throw ValidationException::withMessages(['images' => 'Dodaj zdjęcia wymagane w wybranej kategorii.']);
                }
            }

            if ($changes !== [] && array_replace($previous, $changes) !== $previous) {
                $this->prepareEdit($current);
            }
            $current->forceFill(['draft_data' => array_replace($previous, $changes), 'progress' => $progress, 'edit_version' => $current->edit_version + 1])->save();

            return $current;
        });
    }

    public function assertEditable(Listing $listing): void
    {
        if (! in_array($listing->status, Listing::EDITABLE, true)) {
            throw ValidationException::withMessages(['status' => 'Ten szkic jest zablokowany. Wycofaj zgłoszenie albo poczekaj na decyzję.']);
        }
    }

    public function progress(Listing $listing): int
    {
        return $listing->draft_data === null && $listing->published_at !== null ? 9 : $listing->progress;
    }

    public function prepareEdit(Listing $listing): void
    {
        PaidListingControl::guard($listing);
        $this->assertEditable($listing);
        if (in_array($listing->status, Listing::ACTIVE, true)) {
            ListingLifecycle::event($listing, 'paused', 'edit', (int) $listing->owner_id, 'Wstrzymano widoczność na czas edycji.');
        }
    }
}
