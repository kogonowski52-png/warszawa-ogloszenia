<?php

namespace App\Modules\Catalog;

use App\Modules\Identity\AccountAudit;
use App\Modules\Search\SearchText;
use App\Modules\Users\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use stdClass;

final class CatalogEditor
{
    public const ICONS = ['grid', 'home', 'pin', 'tools', 'bolt', 'car', 'briefcase', 'monitor', 'tag', 'star', 'heart', 'leaf', 'calendar', 'bag'];

    public const LOCATION_TYPES = ['region', 'county', 'municipality', ...CatalogTree::PLACES];

    public function __construct(private CatalogTree $tree) {}

    /** @param array<string,mixed> $input */
    public function save(string $surface, array $input, User $actor, ?string $image = null, ?string $expected = null): int
    {
        $id = DB::transaction(function () use ($surface, $input, $actor, $image, $expected): int {
            DB::table('catalog_settings')->where('id', 1)->lockForUpdate()->first();
            $table = CatalogTree::table($surface);
            $nodes = DB::table($table)->get()->keyBy('id');
            $item = isset($input['id']) ? $nodes->get((int) $input['id']) : null;
            abort_if(isset($input['id']) && ! $item, 404);
            if ($expected !== null && $expected !== hash('sha256', json_encode($item, JSON_THROW_ON_ERROR))) {
                throw ValidationException::withMessages(['category' => 'Kategoria została zmieniona po wyświetleniu podglądu.']);
            }
            $parentId = isset($input['parent_id']) ? (int) $input['parent_id'] : null;
            $parent = $nodes->get($parentId);
            if ($parentId && (! $parent || ($input['state'] === 'active' && ! $parent->is_active))) {
                throw ValidationException::withMessages(['parent_id' => 'Wybierz aktywny węzeł nadrzędny.']);
            }
            $subtree = $item ? $this->subtree($nodes->all(), $item->id) : [];
            if (isset($subtree[$parentId]) || $this->depth($nodes->all(), $parent) + max(1, empty($subtree) ? 1 : max($subtree) + 1) > ($surface === 'category' ? 5 : 8)) {
                throw ValidationException::withMessages(['parent_id' => 'To przeniesienie tworzy cykl lub przekracza głębokość drzewa.']);
            }
            $slug = $input['slug'];
            $redirect = DB::table('catalog_redirects')->where(['surface' => $surface, 'slug' => $slug])->value('destination_id');
            if ($nodes->contains(static fn (stdClass $row) => $row->slug === $slug && $row->id !== $item?->id)
                || ($redirect && $redirect !== $item?->id)) {
                throw ValidationException::withMessages(['slug' => 'Adres jest już zajęty lub ma aktywne przekierowanie.']);
            }
            $row = ['name' => $input['name'], 'slug' => $slug, 'parent_id' => $parentId, 'sort_order' => $input['sort_order'],
                'is_active' => $input['state'] === 'active', 'archived_at' => $input['state'] === 'archived' ? ($item->archived_at ?? now()) : null,
                'seo_title' => $input['seo_title'] ?? null, 'seo_description' => $input['seo_description'] ?? null,
                'seo_indexable' => (bool) ($input['seo_indexable'] ?? false), 'updated_at' => now()];
            if ($surface === 'category') {
                $row += ['icon' => $input['icon'], 'description' => $input['description'] ?? null, 'ad_policy' => $input['ad_policy'],
                    'landing_sections' => json_encode(['popular' => (bool) ($input['show_popular'] ?? false),
                        'locations' => (bool) ($input['show_locations'] ?? false)], JSON_THROW_ON_ERROR)];
                if ($image !== null) {
                    $row['image_key'] = $image;
                }
            } else {
                $row += $this->locationFields($input, $item);
            }
            if ($item) {
                DB::table($table)->where('id', $item->id)->update($row);
                $id = (int) $item->id;
                if ($item->slug !== $slug) {
                    DB::table('catalog_redirects')->updateOrInsert(['surface' => $surface, 'slug' => $item->slug], ['destination_id' => $id]);
                }
                if (! $row['is_active'] && count($subtree) > 1) {
                    DB::table($table)->whereIn('id', array_keys($subtree))->update(['is_active' => false]);
                }
            } else {
                $id = (int) DB::table($table)->insertGetId($row + ['created_at' => now()]);
            }
            DB::table('catalog_redirects')->where(['surface' => $surface, 'slug' => $slug, 'destination_id' => $id])->delete();
            $this->vocabulary($surface, $id, $input['name'], $input['aliases'] ?? []);
            if ($surface === 'category' && array_key_exists('related', $input)) {
                DB::table('category_connections')->where('category_id', $id)->delete();
                foreach ($input['related'] ?? [] as $related) {
                    if ($related !== $id) {
                        DB::table('category_connections')->insertOrIgnore(['category_id' => $id, 'related_id' => $related]);
                    }
                }
            }
            AccountAudit::record('admin.catalog.'.$surface.'.save', null, $actor, ['id' => $id, 'state' => $input['state'], 'slug' => $slug]);

            return $id;
        }, 3);
        $this->tree->invalidate();

        return $id;
    }

    /** @param array<string,mixed> $input
     * @return array<string,mixed>
     */
    private function locationFields(array $input, ?stdClass $existing): array
    {
        $data = ['kind' => $input['kind'], 'popular' => (bool) ($input['popular'] ?? false),
            'reference_latitude' => $input['reference_latitude'] ?? null, 'reference_longitude' => $input['reference_longitude'] ?? null,
            'registry_id' => $input['registry_id'] ?? null, 'source' => $input['source'] ?? null,
            'aliases' => json_encode($input['aliases'] ?? [], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'postal_codes' => json_encode($input['postal_codes'] ?? [], JSON_THROW_ON_ERROR)];
        if (array_key_exists('geometry', $input)) {
            $data['geometry'] = $input['geometry'];
        }
        if ($existing && $existing->kind !== $data['kind'] && DB::table('listings')->where('location_id', $existing->id)->exists()) {
            throw ValidationException::withMessages(['kind' => 'Najpierw przenieś oferty do właściwej lokalizacji.']);
        }

        return $data;
    }

    /** @param array<int,stdClass> $nodes
     * @return array<int,int>
     */
    private function subtree(array $nodes, int $root): array
    {
        $children = [];
        foreach ($nodes as $node) {
            $children[(int) $node->parent_id][] = $node->id;
        }
        $pending = [[$root, 0]];
        $found = [];
        for ($offset = 0; isset($pending[$offset]); $offset++) {
            [$id,$depth] = $pending[$offset];
            if (isset($found[$id])) {
                continue;
            }
            $found[$id] = $depth;
            foreach ($children[$id] ?? [] as $child) {
                $pending[] = [$child, $depth + 1];
            }
        }

        return $found;
    }

    /** @param array<int,stdClass> $nodes */
    private function depth(array $nodes, ?stdClass $parent): int
    {
        $depth = 0;
        while ($parent && $depth < 9) {
            $parent = $nodes[$parent->parent_id] ?? null;
            $depth++;
        }

        return $depth;
    }

    /** @param list<string> $aliases */
    private function vocabulary(string $surface, int $id, string $name, array $aliases): void
    {
        $table = DB::table('catalog_vocabulary');
        (clone $table)->where(['entity_id' => $id, 'surface' => $surface])->delete();
        foreach (array_unique([$name, ...$aliases]) as $label) {
            $prefix = substr(SearchText::fold($label), 0, 120);
            if ($prefix !== '') {
                $table->insertOrIgnore(['entity_id' => $id, 'surface' => $surface, 'prefix' => $prefix, 'label' => $label]);
            }
        }
    }

    /** @param list<int> $order */
    public function reorder(string $surface, ?int $parent, array $order, User $actor): void
    {
        DB::transaction(static function () use ($surface, $parent, $order, $actor): void {
            DB::table('catalog_settings')->where('id', 1)->lockForUpdate()->first();
            $table = CatalogTree::table($surface);
            $query = DB::table($table)->where('parent_id', $parent);
            $siblings = (clone $query)->pluck('id')->all();
            if (count($siblings) !== count($order) || array_diff($siblings, $order) !== []) {
                throw ValidationException::withMessages(['order' => 'Drzewo zmieniło się. Odśwież poziom przed zapisem.']);
            }
            foreach ($order as $offset => $id) {
                (clone $query)->where('id', $id)->update(['sort_order' => ($offset + 1) * 10]);
            }
            AccountAudit::record('admin.catalog.'.$surface.'.order', null, $actor, ['parent_id' => $parent, 'count' => count($order)]);
        }, 3);
        $this->tree->invalidate();
    }

    public function mergeLocation(int $source, int $destination, User $actor): void
    {
        DB::transaction(static function () use ($source, $destination, $actor): void {
            DB::table('catalog_settings')->where('id', 1)->lockForUpdate()->first();
            $rows = DB::table('locations')->whereIn('id', [$source, $destination])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $old = $rows->get($source);
            $new = $rows->get($destination);
            if (! $old || ! $new || ! $new->is_active || $old->kind !== $new->kind
                || ! in_array($new->kind, CatalogTree::PLACES, true) || DB::table('locations')->where('parent_id', $source)->exists()) {
                throw ValidationException::withMessages(['destination' => 'Połącz dwa obszary tego samego typu. Węzeł źródłowy musi być liściem.']);
            }
            DB::table('listings')->where('location_id', $source)->update(['location_id' => $destination]);
            DB::update("UPDATE listings SET draft_data=JSON_SET(draft_data,'$.location_id',?) WHERE JSON_EXTRACT(draft_data,'$.location_id') = ?",
                [$destination, $source]);
            DB::table('user_profiles')->where('location_id', $source)->update(['location_id' => $destination]);
            DB::table('catalog_redirects')->where(['surface' => 'location', 'destination_id' => $source])->update(['destination_id' => $destination]);
            DB::table('catalog_redirects')->updateOrInsert(['surface' => 'location', 'slug' => $old->slug], ['destination_id' => $destination]);
            DB::table('locations')->where('id', $source)->update(['is_active' => false, 'archived_at' => now()]);
            AccountAudit::record('admin.catalog.location.merge', null, $actor, ['source' => $source, 'destination' => $destination]);
        }, 3);
        $this->tree->invalidate();
    }
}
