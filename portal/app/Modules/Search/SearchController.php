<?php

namespace App\Modules\Search;

use App\Modules\Categories\Category;
use App\Modules\Listings\Listing;
use App\Modules\Locations\Location;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

final class SearchController
{
    public function __invoke(Request $request): View|RedirectResponse
    {
        $validator = Validator::make($request->query(), [
            'q' => ['nullable', 'string', 'min:3', 'max:80'],
            'kategoria' => ['nullable', 'string', 'max:100', Rule::exists('categories', 'slug')->where('is_active', true)],
            'lokalizacja' => ['nullable', 'string', 'max:100', Rule::exists('locations', 'slug')->where('is_active', true)],
            'cena_od' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'cena_do' => ['nullable', 'integer', 'min:0', 'max:10000000', Rule::when($request->filled('cena_od'), 'gte:cena_od')],
            'sortuj' => ['nullable', Rule::in(['najnowsze', 'cena'])],
            'page' => ['nullable', 'integer', 'min:1', 'max:500'],
        ], [
            'string' => 'Pole :attribute musi zawierać tekst.',
            'integer' => 'Pole :attribute musi zawierać liczbę całkowitą.',
            'min' => [
                'string' => 'Pole :attribute musi mieć co najmniej :min znaki.',
                'numeric' => 'Minimalna wartość pola :attribute to :min.',
            ],
            'max' => [
                'string' => 'Pole :attribute może mieć najwyżej :max znaków.',
                'numeric' => 'Maksymalna wartość pola :attribute to :max.',
            ],
            'exists' => 'Wybierz pozycję z listy dla pola :attribute.',
            'sortuj.in' => 'Wybierz dostępny sposób sortowania.',
            'cena_do.gte' => 'Cena maksymalna musi być równa lub większa od minimalnej.',
        ], [
            'q' => 'Szukana fraza',
            'kategoria' => 'Kategoria',
            'lokalizacja' => 'Lokalizacja',
            'cena_od' => 'Cena od',
            'cena_do' => 'Cena do',
            'page' => 'Numer strony',
        ]);

        if ($validator->fails()) {
            return to_route('search')->withErrors($validator);
        }
        $filter = $validator->validated();
        $query = Listing::publicCatalog();
        $term = $filter['q'] ?? null;
        if (is_string($term)) {
            $query->whereFullText(['title', 'description'], $term);
        }
        if (isset($filter['kategoria'])) {
            $query->whereHas('category', fn ($query) => $query->where('slug', $filter['kategoria']));
        }
        if (isset($filter['lokalizacja'])) {
            $query->whereHas('location', fn ($query) => $query->where('slug', $filter['lokalizacja']));
        }
        if (isset($filter['cena_od'])) {
            $query->where('price_grosze', '>=', (int) $filter['cena_od'] * 100);
        }
        if (isset($filter['cena_do'])) {
            $query->where('price_grosze', '<=', (int) $filter['cena_do'] * 100);
        }
        if (($filter['sortuj'] ?? null) === 'cena') {
            $query->orderByRaw('price_grosze IS NULL')->orderBy('price_grosze');
        }

        return view('market.search', [
            'listings' => $query->orderByDesc('published_at')->orderByDesc('id')->simplePaginate(12)->appends($filter),
            'categories' => Category::query()->where('is_active', true)->orderBy('name')->limit(250)->get(),
            'locations' => Location::query()->where('is_active', true)->orderBy('name')->limit(250)->get(),
            'filter' => $filter,
        ]);
    }
}
