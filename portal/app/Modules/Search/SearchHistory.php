<?php

namespace App\Modules\Search;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class SearchHistory
{
    public function show(Request $request): View
    {
        return view('search.history', [
            'history' => $this->searches($request), 'categories' => $request->session()->get('catalog.recent', []),
            'enabled' => $request->session()->get('search.history.enabled', true),
        ]);
    }

    /** @return array<string,array<string,mixed>> */
    public function searches(Request $request): array
    {
        return $request->session()->get('search.history.values', []);
    }

    public function search(Request $request, SearchCriteria $criteria): void
    {
        if (! $request->session()->get('search.history.enabled', true) || ! $request->isMethod('GET')) {
            return;
        }
        $params = $criteria->persistent();
        if (array_diff(array_keys($params), ['sortuj']) === [] || isset($criteria->values['lat'])) {
            return;
        }
        $history = $this->searches($request);
        $key = substr(hash('sha256', http_build_query($params)), 0, 20);
        $request->session()->put('search.history.values', array_slice([$key => $params] + $history, 0, 12, true));
    }

    public function category(Request $request, string $slug, string $name): void
    {
        if ($request->session()->get('search.history.enabled', true) && $request->isMethod('GET')) {
            $items = $request->session()->get('catalog.recent', []);
            $request->session()->put('catalog.recent', array_slice([$slug => $name] + $items, 0, 6, true));
        }
    }

    public function change(Request $request): RedirectResponse
    {
        $input = $request->validate(['action' => ['required', 'in:clear,enable,disable,remove'],
            'key' => ['nullable', 'string', 'max:100'], 'surface' => ['nullable', 'in:search,category']]);
        $session = $request->session();
        if (in_array($input['action'], ['clear', 'disable'], true)) {
            $session->forget(['search.history.values', 'catalog.recent']);
        }
        if (in_array($input['action'], ['enable', 'disable'], true)) {
            $session->put('search.history.enabled', $input['action'] === 'enable');
        }
        if ($input['action'] === 'remove' && ! empty($input['key'])) {
            $source = ($input['surface'] ?? '') === 'category' ? 'catalog.recent' : 'search.history.values';
            $values = $session->get($source, []);
            unset($values[$input['key']]);
            $session->put($source, $values);
        }

        return to_route('search.history');
    }
}
