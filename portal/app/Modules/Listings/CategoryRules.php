<?php

namespace App\Modules\Listings;

use App\Modules\Catalog\CatalogAttributes;
use App\Modules\Categories\Category;
use App\Modules\Companies\CompanyPlans;
use App\Modules\Monetization\Credits;
use App\Modules\GuestPublications\GuestOwner;
use App\Modules\GuestPublications\GuestSettings;
use App\Modules\Users\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

final class CategoryRules
{
    /** @return array<string, mixed> */
    public function policy(int $category, string $kind, string $account, bool $fresh = false): array
    {
        $policy = config('listings.policy');
        $source = $category;
        foreach ($this->chain($category, $fresh) as $entry) {
            if ($entry['policy'] !== []) {
                $source = $entry['id'];
                foreach ($entry['policy'] as $name => $value) {
                    $policy[$name] = in_array($name, ['accounts', 'types', 'plans'], true)
                        ? array_replace_recursive($policy[$name] ?? [], $value) : $value;
                }
            }
        }

        return array_replace($policy, $policy['types'][$kind] ?? [], $policy['accounts'][$account] ?? [], ['scope' => $source]);
    }

    public function forListing(Listing $listing, User|GuestOwner $owner, bool $fresh = false): array
    {
        $data = $listing->working();
        $policy = $this->policy((int) $data['category_id'], $data['kind'], GuestOwner::accountType($owner), $fresh);
        $company = $owner instanceof User ? Credits::company($listing, $owner->id) : null;
        if ($company) {
            $tier = CompanyPlans::active($company);
            $policy = array_replace($policy, $policy['plans'][$tier['code']] ?? []);
        }
        if ($listing->publication_intent === 'renewal') {
            $policy['fee_grosze'] = $policy['renewal_fee_grosze'] ?? $policy['fee_grosze'];
            $policy['duration'] = $policy['renewal_duration'] ?? $policy['duration'];
        }
        if ($owner instanceof GuestOwner) {
            $policy['photos'] = min($policy['photos'], (int) GuestSettings::get($fresh)['images']);
            $policy['moderated'] = true;
        } else {
            $policy['photos'] = min(40, $policy['photos'] + Credits::extraPhotos($listing));
        }

        return $policy;
    }

    /** @return array<string, array<string, mixed>> */
    public function definitions(int $category, bool $historical = false, bool $fresh = false): array
    {
        $definitions = [];
        $chain = $this->chain($category, $fresh);
        $assigned = app(CatalogAttributes::class)->assigned(array_column($chain, 'id'), $historical, $fresh);
        foreach ($chain as $entry) {
            foreach ([...$entry['definitions'], ...($assigned[$entry['id']] ?? [])] as $field) {
                $definitions[$field['id']] = $field;
            }
        }
        uasort($definitions, static fn (array $a, array $b): int => $a['order'] <=> $b['order']);

        return $definitions;
    }

    /** @return list<array{id: int, policy: array<string, mixed>, definitions: array<int, array<string, mixed>>}> */
    private function chain(int $category, bool $fresh = false): array
    {
        $read = static function () use ($category): array {
            $found = [];
            $id = $category;
            while ($id && count($found) < 12 && ! isset($found[$id])) {
                $node = Category::query()->find($id, ['id', 'parent_id']);
                if (! $node) {
                    break;
                }
                $row = DB::table('category_listing_rules')->where('category_id', $id)->first();
                $found[$id] = ['id' => $id,
                    'policy' => $row ? json_decode($row->policy, true, flags: JSON_THROW_ON_ERROR) : [],
                    'definitions' => $row ? json_decode($row->definitions, true, flags: JSON_THROW_ON_ERROR) : [],
                ];
                $id = (int) $node->parent_id;
            }

            return array_values(array_reverse($found, true));
        };
        if ($fresh) {
            return $read();
        }
        $generation = Cache::get('listing-rules-version', 'initial');

        return Cache::remember('listing-rules:'.$generation.':'.$category, 180, $read);
    }

    /** @param list<int> $categoryIds
     * @return array<int, list<string>>
     */
    public function allowedTypes(array $categoryIds, string $account): array
    {
        $generation = Cache::get('listing-rules-version', 'initial');

        return Cache::remember('catalog.kinds:'.$generation.':'.$account, 300, static function () use ($categoryIds, $account): array {
            $parents = DB::table('categories')->pluck('parent_id', 'id');
            $policies = DB::table('category_listing_rules')->pluck('policy', 'category_id');
            $types = [];
            foreach ($categoryIds as $category) {
                $id = $category;
                for ($depth = 0; $depth < 8 && $id; $depth++, $id = (int) $parents->get($id)) {
                    $stored = $policies->get($id);
                    $policy = $stored ? json_decode($stored, true, flags: JSON_THROW_ON_ERROR) : [];
                    $allowed = $policy['accounts'][$account]['allowed'] ?? $policy['types']['other']['allowed'] ?? $policy['allowed'] ?? null;
                    if ($allowed !== null) {
                        $types[$category] = $allowed;
                        break;
                    }
                }
                $types[$category] ??= config('listings.policy.allowed');
            }

            return $types;
        });
    }

    public function invalidate(): void
    {
        Cache::forever('listing-rules-version', bin2hex(random_bytes(6)));
    }
}
