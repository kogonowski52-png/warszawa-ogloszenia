<?php

namespace App\Modules\Listings;

use App\Modules\Categories\Category;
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
                    $policy[$name] = in_array($name, ['accounts', 'types'], true)
                        ? array_replace_recursive($policy[$name] ?? [], $value) : $value;
                }
            }
        }

        return array_replace($policy, $policy['types'][$kind] ?? [], $policy['accounts'][$account] ?? [], ['scope' => $source]);
    }

    /** @return array<string, array<string, mixed>> */
    public function definitions(int $category): array
    {
        $definitions = [];
        foreach ($this->chain($category) as $entry) {
            foreach ($entry['definitions'] as $field) {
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

    public function invalidate(): void
    {
        Cache::forever('listing-rules-version', bin2hex(random_bytes(6)));
    }
}
