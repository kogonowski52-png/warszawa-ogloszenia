<?php

namespace App\Modules\Search;

use App\Modules\Catalog\CatalogTree;
use App\Modules\Listings\CategoryRules;
use App\Modules\Listings\ListingPrice;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use stdClass;

final readonly class SearchCriteria
{
    public const SORTS = ['trafnosc' => 'Najtrafniejsze', 'najnowsze' => 'Najnowsze', 'najstarsze' => 'Najstarsze',
        'cena' => 'Od najniższej ceny', 'najdrozsze' => 'Od najwyższej ceny', 'najblizsze' => 'Najbliższe', 'popularne' => 'Najpopularniejsze'];

    /** @param array<string, mixed> $values
     * @param  array<string, array<string, mixed>>  $definitions
     * @param  array<string, array<string, mixed>>  $attributes
     * @param  array{float,float}|null  $origin
     */
    public function __construct(
        public array $values,
        public ?stdClass $category,
        public ?stdClass $location,
        public array $definitions,
        public array $attributes,
        public ?array $origin,
        public ?int $minPrice,
        public ?int $maxPrice,
    ) {}

    /** @param array<string, mixed> $input */
    public static function parse(array $input): self
    {
        $tree = app(CatalogTree::class);
        if (is_array($input['param'] ?? null) && count($input['param']) <= 80) {
            $input['param'] = array_filter($input['param'], static function ($value): bool {
                if (is_array($value)) {
                    return array_filter($value, static fn ($item) => $item !== null && $item !== '') !== [];
                }

                return $value !== null && $value !== '';
            });
        }
        $data = Validator::make($input, [
            'q' => ['nullable', 'string', 'min:3', 'max:80'],
            'kategoria' => ['nullable', 'string', 'regex:/\A[a-z0-9-]{1,100}\z/D'],
            'lokalizacja' => ['nullable', 'string', 'regex:/\A[a-z0-9-]{1,100}\z/D'],
            'dzielnica' => ['nullable', 'string', 'regex:/\A[a-z0-9-]{1,100}\z/D'],
            'rodzaj' => ['nullable', Rule::in(array_keys(config('listings.types')))],
            'cena_od' => ['nullable', 'regex:/\A[0-9]{1,7}(?:[.,][0-9]{1,2})?\z/D'],
            'cena_do' => ['nullable', 'regex:/\A[0-9]{1,7}(?:[.,][0-9]{1,2})?\z/D'],
            'cena_m2_od' => ['nullable', 'integer', 'between:0,10000000'],
            'cena_m2_do' => ['nullable', 'integer', 'between:0,10000000'],
            'rodzaj_ceny' => ['nullable', Rule::in(array_keys(config('listings.price_modes')))],
            'stan' => ['nullable', Rule::in(array_keys(config('listings.conditions')))],
            'konto' => ['nullable', Rule::in(['private', 'company'])],
            'kontakt' => ['nullable', Rule::in(['telefon', 'profil'])],
            'zdjecia' => ['nullable', Rule::in(['1'])],
            'zweryfikowane' => ['nullable', Rule::in(['1'])],
            'aktywnosc' => ['nullable', Rule::in(['dostepne', 'zarezerwowane'])],
            'od_dni' => ['nullable', Rule::in([1, 3, 7, 14, 30, 90])],
            'promien' => ['nullable', 'integer', 'between:1,100'],
            'lat' => ['nullable', 'required_with:lon', 'numeric', 'between:51,54'],
            'lon' => ['nullable', 'required_with:lat', 'numeric', 'between:19,23'],
            'sortuj' => ['nullable', Rule::in(array_keys(self::SORTS))],
            'widok' => ['nullable', Rule::in(['siatka', 'lista', 'mapa'])],
            'page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'param' => ['nullable', 'array', 'max:10'],
        ], [
            'q.min' => 'Szukana fraza musi mieć co najmniej 3 znaki.',
            'cena_od.regex' => 'Podaj cenę minimalną w PLN.',
            'cena_do.regex' => 'Podaj cenę maksymalną w PLN.',
        ])->validate();
        $data = array_filter($data, static fn ($value) => $value !== null && $value !== '');
        $category = $tree->find('category', $data['kategoria'] ?? null);
        $location = $tree->find('location', $data['dzielnica'] ?? $data['lokalizacja'] ?? null);
        if ((isset($data['kategoria']) && ! $category) || ((isset($data['lokalizacja']) || isset($data['dzielnica'])) && ! $location)
            || (isset($data['dzielnica']) && $location?->kind !== 'district')) {
            throw ValidationException::withMessages(['katalog' => 'Wybierz dostępną kategorię lub lokalizację.']);
        }
        if ($category) {
            $data['kategoria'] = $category->slug;
        }
        if ($location) {
            $data['lokalizacja'] = $location->slug;
            unset($data['dzielnica']);
        }
        $low = isset($data['cena_od']) ? ListingPrice::parse((string) $data['cena_od']) : null;
        $high = isset($data['cena_do']) ? ListingPrice::parse((string) $data['cena_do']) : null;
        if ($low !== null && $high !== null && $low > $high) {
            throw ValidationException::withMessages(['cena_do' => 'Cena maksymalna musi być równa lub większa od minimalnej.']);
        }
        $origin = null;
        if (isset($data['lat'], $data['lon'])) {
            $origin = [(float) round((float) $data['lat'], 2), (float) round((float) $data['lon'], 2)];
            [$data['lat'], $data['lon']] = $origin;
        } elseif ($location && $location->reference_latitude !== null) {
            $origin = [(float) $location->reference_latitude, (float) $location->reference_longitude];
        }
        if ((isset($data['promien']) && (! $origin || ! in_array((int) $data['promien'], $tree->radii(), true)))
            || (($data['sortuj'] ?? '') === 'najblizsze' && ! $origin)) {
            throw ValidationException::withMessages(['promien' => 'Wybierz dostępny promień i lokalizację z punktem referencyjnym.']);
        }
        $definitions = $category ? array_filter(app(CategoryRules::class)->definitions((int) $category->id), static fn ($field) => $field['filterable'] && $field['visible']) : [];
        if (array_key_exists('cena_m2_od', $data) || array_key_exists('cena_m2_do', $data)) {
            if (($definitions['area']['unit'] ?? null) !== 'm²' || (int) ($data['cena_m2_od'] ?? 0) > (int) ($data['cena_m2_do'] ?? PHP_INT_MAX)) {
                throw ValidationException::withMessages(['cena_m2_do' => 'Sprawdź zakres ceny za metr w kategorii nieruchomości.']);
            }
        }
        $filters = [];
        $public = [];
        foreach ($data['param'] ?? [] as $key => $value) {
            if (! is_string($key) || ! isset($definitions[$key])) {
                throw ValidationException::withMessages(['param' => 'Wybierz filtr z bieżącej kategorii.']);
            }
            $filter = self::parameter($definitions[$key], $value);
            if ($filter !== []) {
                $filters[$key] = $filter;
                $public[$key] = $value;
            }
        }
        foreach ($filters as $key => $filter) {
            $parent = $definitions[$key]['depends_on'] ?? null;
            if ($parent && isset($filter['exact']) && ! empty($definitions[$key]['option_parents'])) {
                $selectedParents = $filters[$parent]['exact'] ?? [];
                foreach ($filter['exact'] as $option) {
                    if ($selectedParents !== [] && ! in_array($definitions[$key]['option_parents'][$option] ?? '', $selectedParents, true)) {
                        throw ValidationException::withMessages(['param' => 'Opcja zależna nie odpowiada wybranemu filtrowi nadrzędnemu.']);
                    }
                }
            }
        }
        unset($data['param']);
        if ($public !== []) {
            ksort($public);
            $data['param'] = $public;
        }
        ksort($data);

        return new self($data, $category, $location, $definitions, $filters, $origin, $low, $high);
    }

    /** @param array<string, mixed> $field
     * @return array<string, mixed>
     */
    private static function parameter(array $field, mixed $value): array
    {
        $error = static fn () => ValidationException::withMessages(['param' => 'Nieprawidłowa wartość filtra „'.$field['name'].'”.']);
        if ($value === null || $value === '') {
            return [];
        }
        if (in_array($field['type'], ['integer', 'decimal', 'money', 'range', 'unit', 'date'], true)) {
            if (! is_array($value) || array_diff(array_keys($value), ['od', 'do', 'jednostka']) !== []) {
                throw $error();
            }
            $range = [];
            foreach (['od' => 'min', 'do' => 'max'] as $key => $bound) {
                if (! isset($value[$key]) || $value[$key] === '') {
                    continue;
                }
                $input = $value[$key];
                if (! is_scalar($input)) {
                    throw $error();
                }
                $input = (string) $input;
                if ($field['type'] === 'date') {
                    if (! preg_match('/\A([0-9]{4})-([0-9]{2})-([0-9]{2})\z/D', $input, $parts)
                        || ! checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
                        throw $error();
                    }
                    $range[$bound] = (int) str_replace('-', '', $input);
                } elseif ($field['unit'] === 'PLN') {
                    $range[$bound] = ListingPrice::parse($input) ?? throw $error();
                } else {
                    $pattern = $field['type'] === 'integer' ? '/\A-?[0-9]{1,9}\z/D' : '/\A-?[0-9]{1,9}(?:[.,][0-9]{1,4})?\z/D';
                    if (! preg_match($pattern, $input)) {
                        throw $error();
                    }
                    $range[$bound] = str_replace(',', '.', $input);
                }
            }
            if (isset($range['min'], $range['max']) && $range['min'] > $range['max']) {
                throw $error();
            }
            if (isset($value['jednostka']) && $value['jednostka'] !== '') {
                if ($field['type'] !== 'unit' || ! is_string($value['jednostka']) || ! isset($field['options'][$value['jednostka']])) {
                    throw $error();
                }
                $range['unit'] = $value['jednostka'];
            }

            return $range;
        }
        $options = is_array($value) ? $value : [$value];
        if (! array_is_list($options) || count($options) > 8) {
            throw $error();
        }
        $values = [];
        foreach ($options as $option) {
            if ($option === null || $option === '') {
                continue;
            }
            if (! is_scalar($option) || strlen((string) $option) > 120) {
                throw $error();
            }
            $option = (string) $option;
            $values[] = match ($field['type']) {
                'boolean' => in_array($option, ['0', '1'], true) ? $option : throw $error(),
                'select','multiple' => isset($field['options'][$option]) ? $option : throw $error(),
                default => SearchText::fold($option),
            };
        }

        return $values !== [] ? ['exact' => array_values(array_unique($values))] : [];
    }

    /** @return array<string, mixed> */
    public function persistent(): array
    {
        return array_diff_key($this->values, array_flip(['page', 'widok', 'lat', 'lon']));
    }
}
