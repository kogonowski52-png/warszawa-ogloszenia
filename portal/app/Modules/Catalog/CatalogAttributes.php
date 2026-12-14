<?php

namespace App\Modules\Catalog;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

final class CatalogAttributes
{
    public const TYPES = ['text', 'integer', 'decimal', 'money', 'date', 'boolean', 'select', 'multiple', 'range', 'unit'];

    /** @param list<int> $path
     * @return array<int, list<array<string, mixed>>>
     */
    public function assigned(array $path, bool $historical = false, bool $fresh = false): array
    {
        if ($path === []) {
            return [];
        }
        $key = 'catalog.attributes:'.Cache::get('listing-rules-version', 'initial').':'.implode('-', $path).':'.(int) $historical;

        $load = static function () use ($path, $historical): array {
            $links = DB::table('catalog_category_attributes as link')->join('catalog_attributes as attribute', 'attribute.attribute_key', '=', 'link.attribute_key')
                ->whereIn('link.category_id', $path)->when(! $historical, fn ($query) => $query->whereNull('attribute.archived_at'))
                ->where(fn ($query) => $query->where('link.inherit', true)->orWhere('link.category_id', end($path)))
                ->orderBy('link.sort_order')->get(['link.category_id', 'link.sort_order', 'attribute.name',
                    'attribute.definition', 'attribute.dictionary_key', 'attribute.version', 'attribute.archived_at']);
            $keys = $links->pluck('dictionary_key')->filter()->unique()->all();
            $options = DB::table('catalog_dictionary_entries')->whereIn('dictionary_key', $keys)
                ->when(! $historical, fn ($query) => $query->where('is_active', true))
                ->orderBy('sort_order')->get()->groupBy('dictionary_key');
            $data = [];
            foreach ($links as $row) {
                $field = json_decode($row->definition, true, flags: JSON_THROW_ON_ERROR);
                $field['name'] = $row->name;
                $field['order'] = $row->sort_order;
                $field['version'] = $row->version;
                $field['dictionary_key'] = $row->dictionary_key;
                if ($row->dictionary_key) {
                    $entries = $options->get($row->dictionary_key, collect());
                    $field['options'] = $entries->pluck('label', 'entry_key')->all();
                    $field['option_parents'] = $entries->pluck('parent_entry', 'entry_key')->filter()->all();
                }
                $data[$row->category_id][] = $field;
            }

            return $data;
        };

        return $fresh ? $load() : Cache::remember($key, 180, $load);
    }

    /** @param array<string, mixed> $field
     * @param  array<string, mixed>  $values
     */
    public static function available(array $field, array $values): bool
    {
        $parent = $field['depends_on'] ?? null;
        if ($parent === null) {
            return true;
        }
        $selected = $values[$parent] ?? null;
        if (! is_string($selected) && ! is_int($selected)) {
            return false;
        }
        if (! empty($field['when'])) {
            return in_array((string) $selected, $field['when'], true);
        }
        if (! empty($field['option_parents'])) {
            return in_array((string) $selected, $field['option_parents'], true);
        }

        return true;
    }
}
