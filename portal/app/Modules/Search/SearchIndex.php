<?php

namespace App\Modules\Search;

use App\Modules\Catalog\CatalogTree;
use App\Modules\Listings\CategoryRules;
use App\Modules\Listings\Listing;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

final class SearchIndex
{
    /** @param list<Listing> $listings */
    public function refresh(array $listings): void
    {
        if ($listings === []) {
            return;
        }
        $tree = app(CatalogTree::class);
        $categories = $tree->nodes('category');
        $locations = $tree->nodes('location');
        $revision = (int) DB::table('catalog_settings')->where('id', 1)->value('revision');
        $models = new Collection($listings);
        $models->load(['owner:id,name', 'company:user_id,name']);
        $definitions = [];
        $documents = $attributes = [];
        foreach ($listings as $listing) {
            $fields = $definitions[$listing->category_id] ??= app(CategoryRules::class)->definitions($listing->category_id);
            $visibleText = [];
            foreach ($listing->parameters ?? [] as $key => $value) {
                if (! ($fields[$key]['visible'] ?? false)) {
                    continue;
                }
                $field = $fields[$key];
                if ($field['filterable']) {
                    $attributes = [...$attributes, ...$this->indexValues($listing->id, $key, $field, $value)];
                }
                if (! is_array($value)) {
                    $placed = is_bool($value) ? (int) $value : (string) $value;
                    $visibleText[] = $field['options'][$placed] ?? (string) $placed;
                } elseif (array_is_list($value)) {
                    foreach ($value as $item) {
                        if (is_scalar($item)) {
                            $visibleText[] = $field['options'][(string) $item] ?? (string) $item;
                        }
                    }
                }
            }
            $categoryLabels = array_map(static fn ($row) => $row->name, $tree->path('category', $listing->category_id));
            $words = SearchText::fold(implode(' ', [$listing->title, $listing->description,
                $categories->get($listing->category_id)?->name, $locations->get((int) $listing->location_id)?->name,
                $listing->company->name ?? $listing->owner?->name, ...$categoryLabels, ...$visibleText]));
            $codes = array_slice(array_filter(array_unique(explode(' ', $words)), static fn (string $word) => strlen($word) === 2), 0, 60);
            $documents[] = ['listing_id' => $listing->id, 'headline' => mb_substr(SearchText::fold($listing->title), 0, 220),
                'searchable' => mb_substr($words.' '.implode(' ', array_map(static fn (string $word) => 'kod'.$word, $codes)), 0, 16000),
                'revision' => $revision];
        }
        DB::transaction(static function () use ($documents, $attributes, $revision): void {
            $ids = array_column($documents, 'listing_id');
            DB::table('listing_search_documents')->upsert($documents, ['listing_id'], ['headline', 'searchable', 'revision']);
            DB::table('listing_search_values')->whereIn('listing_id', $ids)->delete();
            foreach (array_chunk($attributes, 300) as $chunk) {
                DB::table('listing_search_values')->insert($chunk);
            }
            DB::table('listings')->whereIn('id', $ids)->update(['catalog_index_revision' => $revision]);
        });
    }

    /** @param array<string, mixed> $field
     * @return list<array<string, mixed>>
     */
    private function indexValues(int $id, string $key, array $field, mixed $raw): array
    {
        if (in_array($field['type'], ['integer', 'decimal', 'money', 'range', 'unit', 'date'], true)) {
            $from = $to = $raw;
            $unit = null;
            if ($field['type'] === 'date') {
                $from = $to = str_replace('-', '', (string) $raw);
            } elseif ($field['type'] === 'range') {
                $from = $raw['from'] ?? null;
                $to = $raw['to'] ?? null;
            } elseif ($field['type'] === 'unit') {
                $unit = $raw['unit'] ?? null;
                $from = $to = $raw['value'] ?? null;
            }
            if (! is_numeric($from) || ! is_numeric($to)) {
                return [];
            }

            return [['listing_id' => $id, 'attribute_key' => $key, 'item_no' => 0, 'exact_value' => null,
                'value_min' => $from, 'value_max' => $to, 'unit_key' => $unit]];
        }
        $rows = [];
        $items = is_array($raw) ? array_values($raw) : [$raw];
        foreach (array_slice($items, 0, 60) as $index => $item) {
            if (! is_scalar($item)) {
                continue;
            }
            $value = is_bool($item) ? (string) (int) $item : (string) $item;
            $rows[] = ['listing_id' => $id, 'attribute_key' => $key, 'item_no' => $index,
                'exact_value' => mb_substr($field['type'] === 'text' ? SearchText::fold($value) : $value, 0, 160),
                'value_min' => null, 'value_max' => null, 'unit_key' => null];
        }

        return $rows;
    }

    public function tick(): void
    {
        $revision = (int) DB::table('catalog_settings')->where('id', 1)->value('revision');
        DB::transaction(function () use ($revision): void {
            $listings = Listing::query()->where('catalog_index_revision', '<', $revision)
                ->where('catalog_active', true)->where('visibility', 'public')
                ->orderBy('catalog_index_revision')->orderBy('id')->limit(25)->lock('FOR UPDATE SKIP LOCKED')->get();
            $this->refresh($listings->all());
        });
    }
}
