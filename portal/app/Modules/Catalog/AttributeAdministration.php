<?php

namespace App\Modules\Catalog;

use App\Modules\Identity\AccountAudit;
use App\Modules\Listings\CategoryRules;
use App\Modules\Search\SearchText;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class AttributeAdministration
{
    public function __construct(private CatalogTree $tree, private CategoryRules $rules) {}

    public function index(Request $request): View
    {
        $filter = $request->validate(['attribute' => ['nullable', 'string', 'exists:catalog_attributes,attribute_key'], 'q' => ['nullable', 'string', 'max:80']]);
        $query = DB::table('catalog_attributes');
        if (isset($filter['q'])) {
            $query->where('name', 'like', '%'.addcslashes($filter['q'], '\\%_').'%');
        }
        $items = $query->orderBy('name')->simplePaginate(26)->appends($filter);
        $item = isset($filter['attribute']) ? DB::table('catalog_attributes')->where('attribute_key', $filter['attribute'])->first() : null;
        $definition = $item ? json_decode($item->definition, true, flags: JSON_THROW_ON_ERROR) : [];
        $links = $item ? DB::table('catalog_category_attributes')->where('attribute_key', $item->attribute_key)->get() : collect();
        $categories = $this->tree->nodes('category');
        $dictionaries = DB::table('catalog_dictionaries')->orderBy('name')->get();

        return view('admin.catalog.attributes', compact('items', 'item', 'definition', 'links', 'categories', 'dictionaries', 'filter'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'key' => ['required', 'string', 'regex:/\A[a-z][a-z0-9_]{1,39}\z/D'], 'name' => ['required', 'string', 'max:100'],
            'type' => ['required', Rule::in(CatalogAttributes::TYPES)], 'unit' => ['nullable', 'string', 'max:24'],
            'minimum' => ['nullable', 'numeric', 'between:-1000000000,1000000000'],
            'maximum' => ['nullable', 'numeric', 'between:-1000000000,1000000000', 'gte:minimum'],
            'dictionary' => ['nullable', 'string', 'exists:catalog_dictionaries,dictionary_key'],
            'options' => ['nullable', 'string', 'max:4500'],
            'required' => ['nullable', 'boolean'], 'visible' => ['nullable', 'boolean'], 'card' => ['nullable', 'boolean'],
            'filterable' => ['nullable', 'boolean'], 'archive' => ['nullable', 'boolean'],
            'depends_on' => ['nullable', 'string', 'regex:/\A[a-z][a-z0-9_]{1,39}\z/D', 'different:key'],
            'condition' => ['nullable', 'string', 'max:220'],
        ]);
        $type = $data['type'];
        $options = $this->options($data['options'] ?? null);
        if (in_array($type, ['select', 'multiple', 'unit'], true) && empty($data['dictionary']) && $options === []) {
            throw ValidationException::withMessages(['options' => 'Dodaj opcje lub przypisz słownik.']);
        }
        if (! empty($data['dictionary']) && ! in_array($type, ['select', 'multiple', 'unit'], true)) {
            throw ValidationException::withMessages(['dictionary' => 'Wybierz typ pola obsługujący słownik.']);
        }
        if (! empty($data['condition']) && empty($data['depends_on'])) {
            throw ValidationException::withMessages(['condition' => 'Warunek wymaga pola nadrzędnego.']);
        }
        DB::transaction(function () use ($data, $options, $request): void {
            DB::table('catalog_settings')->where('id', 1)->lockForUpdate()->first();
            $existing = DB::table('catalog_attributes')->where('attribute_key', $data['key'])->first();
            $previous = $existing ? json_decode($existing->definition, true, flags: JSON_THROW_ON_ERROR) : [];
            if ($existing && ($previous['type'] !== $data['type'] || $existing->dictionary_key !== ($data['dictionary'] ?? null))) {
                throw ValidationException::withMessages(['type' => 'Utwórz nowy klucz dla niezgodnego typu lub słownika.']);
            }
            $definition = ['id' => $previous['id'] ?? $data['key'], 'type' => $data['type'], 'unit' => $data['unit'] ?? null,
                'options' => $options + ($previous['options'] ?? []), 'required' => (bool) ($data['required'] ?? false),
                'rules' => array_filter(['min' => $data['minimum'] ?? null, 'max' => $data['maximum'] ?? null], static fn ($value) => $value !== null),
                'default' => $previous['default'] ?? null, 'visible' => (bool) ($data['visible'] ?? false),
                'card' => (bool) ($data['card'] ?? false), 'filterable' => (bool) ($data['filterable'] ?? false),
                'depends_on' => $data['depends_on'] ?? null,
                'when' => array_values(array_filter(array_map('trim', explode(',', $data['condition'] ?? ''))))];
            $row = ['name' => $data['name'], 'definition' => json_encode($definition, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'dictionary_key' => $data['dictionary'] ?? null, 'version' => $existing ? (int) $existing->version + 1 : 1,
                'archived_at' => ! empty($data['archive']) ? now() : null];
            if ($existing) {
                DB::table('catalog_attribute_versions')->insertOrIgnore(['attribute_key' => $data['key'], 'version' => $existing->version,
                    'snapshot' => json_encode($existing, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)]);
            }
            DB::table('catalog_attributes')->updateOrInsert(['attribute_key' => $data['key']], $row);
            foreach (DB::table('catalog_category_attributes')->where('attribute_key', $data['key'])->pluck('category_id') as $category) {
                $this->validateDependency((int) $category, $definition, $row['dictionary_key']);
            }
            DB::table('catalog_attribute_versions')->insert(['attribute_key' => $data['key'], 'version' => $row['version'],
                'snapshot' => json_encode($row, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)]);
            AccountAudit::record('admin.catalog.attribute.save', null, $request->user(), ['attribute' => $data['key'], 'version' => $row['version']]);
        }, 3);
        $this->tree->invalidate();

        return to_route('admin.catalog.attributes', ['attribute' => $data['key']])->with('notice', 'Wersja definicji zapisana.');
    }

    public function assign(Request $request): RedirectResponse
    {
        $data = $request->validate(['key' => ['required', 'exists:catalog_attributes,attribute_key'],
            'category_id' => ['required', 'integer', 'exists:categories,id'], 'sort_order' => ['required', 'integer', 'between:0,100000'],
            'inherit' => ['nullable', 'boolean']]);
        DB::transaction(function () use ($request, $data): void {
            DB::table('catalog_settings')->where('id', 1)->lockForUpdate()->first();
            $attribute = DB::table('catalog_attributes')->where('attribute_key', $data['key'])->first();
            $definition = json_decode($attribute->definition, true, flags: JSON_THROW_ON_ERROR);
            $this->validateDependency((int) $data['category_id'], $definition, $attribute->dictionary_key);
            DB::table('catalog_category_attributes')->updateOrInsert(['attribute_key' => $data['key'], 'category_id' => $data['category_id']],
                ['sort_order' => $data['sort_order'], 'inherit' => (bool) ($data['inherit'] ?? false)]);
            AccountAudit::record('admin.catalog.attribute.assign', null, $request->user(), ['attribute' => $data['key'], 'category_id' => $data['category_id']]);
        }, 3);
        $this->tree->invalidate();

        return to_route('admin.catalog.attributes', ['attribute' => $data['key']])->with('notice', 'Przypisanie zapisane.');
    }

    /** @param array<string,mixed> $definition */
    private function validateDependency(int $category, array $definition, ?string $dictionary): void
    {
        $fields = $this->rules->definitions($category);
        $parent = $definition['depends_on'] ?? null;
        $seen = [$definition['id'] => true];
        if ($parent !== null && ! isset($fields[$parent])) {
            throw ValidationException::withMessages(['depends_on' => 'W kategorii musi istnieć parametr nadrzędny.']);
        }
        if ($dictionary && $parent !== null) {
            $source = DB::table('catalog_dictionaries')->where('dictionary_key', $dictionary)->value('parent_dictionary');
            if ($source && ($fields[$parent]['dictionary_key'] ?? null) !== $source) {
                throw ValidationException::withMessages(['dictionary' => 'Słownik nadrzędny nie odpowiada parametrowi zależności.']);
            }
        }
        while ($parent !== null) {
            if (isset($seen[$parent])) {
                throw ValidationException::withMessages(['depends_on' => 'Zależność tworzy cykl.']);
            }
            $seen[$parent] = true;
            $parent = $fields[$parent]['depends_on'] ?? null;
        }
    }

    /** @return array<string,string> */
    private function options(?string $text): array
    {
        $options = [];
        foreach (array_filter(preg_split('/\R/', $text ?? '') ?: []) as $line) {
            [$key,$label] = array_pad(explode('=', $line, 2), 2, '');
            if (! preg_match('/\A[a-z0-9_-]{1,48}\z/D', trim($key)) || trim($label) === '' || mb_strlen($label) > 120 || count($options) >= 100) {
                throw ValidationException::withMessages(['options' => 'Użyj osobnych wierszy klucz=etykieta, maksymalnie 100 opcji.']);
            }
            $options[trim($key)] = trim($label);
        }

        return $options;
    }

    public function dictionary(Request $request): View|RedirectResponse
    {
        $sets = DB::table('catalog_dictionaries')->orderBy('name')->get();
        if ($request->isMethod('GET')) {
            return view('admin.catalog.dictionaries', ['sets' => $sets, 'preview' => null]);
        }
        $fields = $request->validate(['key' => ['required', 'regex:/\A[a-z0-9-]{2,48}\z/D'], 'name' => ['required', 'string', 'max:100'],
            'source' => ['required', 'string', 'max:250'], 'parent' => ['nullable', 'exists:catalog_dictionaries,dictionary_key', 'different:key'],
            'contents' => ['required', 'string', 'json', 'max:55000'], 'mode' => ['required', 'in:preview,apply']]);
        $raw = json_decode($fields['contents'], true, flags: JSON_THROW_ON_ERROR);
        $rows = Validator::make(['rows' => $raw], ['rows' => ['required', 'array', 'list', 'max:150'], 'rows.*' => ['required', 'array:key,label,parent,active'],
            'rows.*.key' => ['required', 'distinct', 'regex:/\A[a-z0-9-]{1,48}\z/D'], 'rows.*.label' => ['required', 'string', 'max:120'],
            'rows.*.parent' => ['nullable', 'string', 'max:48'], 'rows.*.active' => ['nullable', 'boolean']])->validate()['rows'];
        $parentKeys = ! empty($fields['parent']) ? DB::table('catalog_dictionary_entries')->where('dictionary_key', $fields['parent'])->pluck('entry_key')->all() : [];
        foreach ($rows as $item) {
            if (($parentKeys !== [] && ! in_array($item['parent'] ?? '', $parentKeys, true)) || (empty($fields['parent']) && ! empty($item['parent']))) {
                throw ValidationException::withMessages(['contents' => 'Opcja nie należy do wybranego słownika nadrzędnego.']);
            }
        }
        if ($fields['mode'] === 'preview') {
            return view('admin.catalog.dictionaries', ['sets' => $sets, 'preview' => $rows, 'fields' => $fields]);
        }
        $request->validate(['confirm' => ['accepted']]);
        DB::transaction(static function () use ($fields, $rows, $request): void {
            DB::table('catalog_settings')->where('id', 1)->lockForUpdate()->first();
            $existing = DB::table('catalog_dictionaries')->where('dictionary_key', $fields['key'])->first();
            if ($existing && $existing->parent_dictionary !== ($fields['parent'] ?? null)) {
                throw ValidationException::withMessages(['parent' => 'Zmiana hierarchii wymaga nowego klucza słownika.']);
            }
            DB::table('catalog_dictionaries')->updateOrInsert(['dictionary_key' => $fields['key']], [
                'name' => $fields['name'], 'source' => $fields['source'], 'parent_dictionary' => $fields['parent'] ?? null,
            ]);
            $batch = [];
            foreach ($rows as $offset => $item) {
                $batch[] = ['dictionary_key' => $fields['key'], 'entry_key' => $item['key'], 'parent_entry' => $item['parent'] ?? null,
                    'label' => $item['label'], 'search_label' => SearchText::fold($item['label']), 'is_active' => (bool) ($item['active'] ?? true), 'sort_order' => ($offset + 1) * 10];
            }
            DB::table('catalog_dictionary_entries')->upsert($batch, ['dictionary_key', 'entry_key'], ['parent_entry', 'label', 'search_label', 'is_active', 'sort_order']);
            AccountAudit::record('admin.catalog.dictionary.import', null, $request->user(), ['dictionary' => $fields['key'], 'count' => count($batch)]);
        }, 3);
        $this->tree->invalidate();

        return to_route('admin.catalog.dictionaries')->with('notice', 'Opcje słownika zaktualizowane.');
    }
}
