<?php

namespace App\Modules\ServiceRequests;

use App\Modules\Catalog\CatalogTree;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use stdClass;

final class RequestForms
{
    public const STEPS = [1 => 'Wybierz usługę', 'Kategoria i specjalizacja', 'Parametry prac', 'Opis zlecenia', 'Zdjęcia',
        'Lokalizacja', 'Budżet', 'Termin', 'Wykonawcy i kontakt', 'Podgląd i moderacja'];

    public function __construct(private CatalogTree $tree) {}

    /** @return Collection<int,stdClass> */
    public function categories(): Collection
    {
        $available = $this->configuration();

        return $this->tree->nodes('category')->filter(function (stdClass $row) use ($available): bool {
            if (! $row->is_active) {
                return false;
            }
            foreach (array_reverse($this->tree->path('category', $row->id)) as $node) {
                if (isset($available[$node->id])) {
                    return (bool) $available[$node->id]->enabled;
                }
            }

            return false;
        });
    }

    /** @return Collection<int,stdClass> */
    public function groups(): Collection
    {
        $categories = $this->categories();

        return $categories->filter(static fn (stdClass $category): bool => $category->parent_id === null
            || ! $categories->has($category->parent_id)
            || $categories->get($category->parent_id)->slug === 'uslugi');
    }

    /** @return array<string,array<string,mixed>> */
    public function definitions(int $id): array
    {
        $configured = $this->configuration();
        $result = [];
        foreach ($this->tree->path('category', $id) as $node) {
            if (! isset($configured[$node->id])) {
                continue;
            }
            $row = $configured[$node->id];
            $result = array_replace($result, RequestData::decode($row->shared_fields), RequestData::decode($row->fields));
        }

        return $result;
    }

    /** @return Collection<int,stdClass> */
    private function configuration(): Collection
    {
        return Cache::remember('jobs.forms', 60, static fn () => DB::table('request_category_forms as f')
            ->leftJoin('request_form_sets as s', 's.code', '=', 'f.form_code')->get(['f.category_id', 'f.enabled', 'f.fields', 's.fields as shared_fields'])
            ->keyBy('category_id'));
    }

    /** @param array<string,mixed> $parameters
     * @return array<string,mixed>
     */
    public function input(int $id, array $parameters): array
    {
        $rules = $labels = [];
        foreach ($this->definitions($id) as $key => $field) {
            $labels[$key] = $field['label'];
            $rules[$key] = [empty($field['required']) ? 'nullable' : 'required', ...match ($field['type']) {
                'integer' => ['integer', 'min:'.$field['min'], 'max:'.$field['max']],
                'select' => ['string', Rule::in($field['choices'])],
                'bool' => ['boolean'],
                default => ['string', 'max:170'],
            }];
        }

        return Validator::make($parameters, $rules, attributes: $labels)->validate();
    }

    /** @param array<string,mixed> $parameters
     * @return array<string,array<string,mixed>>
     */
    public function display(int $id, array $parameters): array
    {
        $labels = [];
        foreach ($this->definitions($id) as $key => $field) {
            if (isset($parameters[$key]) && $parameters[$key] !== '') {
                $labels[$key] = ['name' => $field['label'], 'value' => $field['type'] === 'bool' ? ($parameters[$key] ? 'Tak' : 'Nie') : $parameters[$key]];
            }
        }

        return $labels;
    }

    /** @return array<string,mixed> */
    public static function configure(?string $json): array
    {
        try {
            $values = $json === null ? [] : json_decode($json, true, flags: JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw ValidationException::withMessages(['fields' => 'Wprowadź poprawne definicje pól w formacie JSON.']);
        }
        if (! is_array($values) || count($values) > 24) {
            throw ValidationException::withMessages(['fields' => 'Formularz może zawierać do 24 lokalnych pól.']);
        }
        foreach ($values as $key => $field) {
            $valid = is_string($key) && preg_match('/\A[a-z][a-z0-9_]{0,39}\z/D', $key) && is_array($field);
            if (! $valid) {
                throw ValidationException::withMessages(['fields' => 'Pola muszą mieć unikalny klucz złożony z małych liter, cyfr i podkreślników.']);
            }
            Validator::make($field, ['label' => ['required', 'string', 'max:90'], 'type' => ['required', 'in:text,integer,select,bool'],
                'required' => ['nullable', 'boolean'], 'min' => ['required_if:type,integer', 'integer', 'between:0,10000000'],
                'max' => ['required_if:type,integer', 'integer', 'between:1,10000000', 'gte:min'],
                'choices' => ['required_if:type,select', 'nullable', 'list', 'between:2,30'], 'choices.*' => ['distinct', 'string', 'max:90']])->validate();
        }

        return $values;
    }
}
