<?php

namespace App\Modules\Catalog;

use App\Modules\Listings\CategoryRules;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use stdClass;

final class CatalogTree
{
    public const PLACES = ['city', 'district', 'town', 'village', 'area'];

    public static function table(string $surface): string
    {
        return match ($surface) {
            'category' => 'categories',
            'location' => 'locations',
            default => throw new \InvalidArgumentException('Nieznany rodzaj katalogu.'),
        };
    }

    /** @return Collection<int, stdClass> */
    public function nodes(string $surface): Collection
    {
        return Cache::remember('catalog.nodes.'.$surface, 300, static fn () => DB::table(self::table($surface))
            ->orderBy('sort_order')->orderBy('id')->get()->keyBy('id'));
    }

    /** @return list<int> */
    public function descendants(string $surface, int $root, bool $active = true): array
    {
        $nodes = $this->nodes($surface);
        $children = $nodes->filter(static fn (stdClass $node) => ! $active || $node->is_active)->groupBy('parent_id');
        $pending = [$root];
        $found = [];
        for ($offset = 0; isset($pending[$offset]); $offset++) {
            $id = $pending[$offset];
            if (isset($found[$id])) {
                continue;
            }
            $found[$id] = true;
            foreach ($children->get($id, []) as $child) {
                $pending[] = (int) $child->id;
            }
        }

        return array_keys($found);
    }

    /** @return list<stdClass> */
    public function path(string $surface, int $id): array
    {
        $path = [];
        $nodes = $this->nodes($surface);
        while ($id && count($path) < 10 && ! isset($path[$id]) && ($node = $nodes->get($id))) {
            $path[$id] = $node;
            $id = (int) $node->parent_id;
        }

        return array_reverse(array_values($path));
    }

    public function find(string $surface, ?string $slug): ?stdClass
    {
        if ($slug === null) {
            return null;
        }
        $nodes = $this->nodes($surface);
        $item = $nodes->firstWhere('slug', $slug);
        if (! $item || ! $item->is_active) {
            $target = DB::table('catalog_redirects')->where(['surface' => $surface, 'slug' => $slug])->value('destination_id');
            $item = $target ? $nodes->get((int) $target) : null;
        }

        return $item && $item->is_active ? $item : null;
    }

    /** @return Collection<int, stdClass> */
    public function roots(): Collection
    {
        return Cache::remember('catalog.roots', 300, static fn () => DB::table('categories')->where('is_active', true)
            ->whereNull('parent_id')->orderBy('sort_order')->orderBy('id')->get(['id', 'slug', 'name', 'icon']));
    }

    /** @return Collection<int, stdClass> */
    public function places(): Collection
    {
        return Cache::remember('catalog.places', 300, static fn () => DB::table('locations')->where('is_active', true)
            ->whereIn('kind', self::PLACES)->orderByDesc('popular')->orderBy('name')->get([
                'id', 'slug', 'name', 'kind', 'reference_latitude', 'reference_longitude',
            ]));
    }

    /** @return list<int> */
    public function radii(): array
    {
        return Cache::remember('catalog.radii', 300, static fn () => json_decode((string) DB::table('catalog_settings')
            ->where('id', 1)->value('radii'), true, flags: JSON_THROW_ON_ERROR));
    }

    public function invalidate(): void
    {
        foreach (['catalog.nodes.category', 'catalog.nodes.location', 'catalog.roots', 'catalog.places', 'catalog.radii',
            'home-categories', 'home-locations', 'listing-locations', 'listing-wizard-categories'] as $name) {
            Cache::forget($name);
        }
        app(CategoryRules::class)->invalidate();
        DB::table('catalog_settings')->where('id', 1)->increment('revision');
    }
}
