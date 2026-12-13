<?php

namespace App\Modules\Administration;

use App\Modules\Core\Appearance;
use App\Modules\Identity\AccountAudit;
use App\Modules\Users\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class AppearanceController
{
    public function show(): View
    {
        return view('admin.appearance', ['appearance' => Appearance::get()]);
    }

    public function save(Request $request): RedirectResponse
    {
        $allowedSections = array_keys(Appearance::SECTIONS);
        $values = $request->validate([
            'logo' => ['required', Rule::in(array_keys(Appearance::logos()))],
            'hero' => ['required', Rule::in(array_keys(Appearance::heroes()))],
            'heading' => 'required|string|max:85',
            'accent' => 'required|string|max:32',
            'intro' => 'required|string|max:155',
            'popular' => 'nullable|string|max:650',
            'categories' => 'nullable|array|max:10',
            'categories.*' => ['string', 'distinct', Rule::in(array_keys(Appearance::CATEGORIES))],
            'districts' => 'nullable|array|max:8',
            'districts.*' => ['string', 'distinct', Rule::in(array_keys(Appearance::localAreas()))],
            'sections' => 'nullable|array|max:6',
            'sections.*' => ['string', 'distinct', Rule::in($allowedSections)],
            'order' => 'required|array:'.implode(',', $allowedSections),
            'order.*' => 'required|integer|min:1|max:99',
            'listing_limit' => 'required|integer|between:2,5',
            'marketing' => 'nullable|boolean',
            'marketing_title' => 'required|string|max:70',
            'marketing_action' => 'required|string|max:40',
            'footer' => 'required|string|max:320',
            'social' => 'nullable|array:'.implode(',', array_keys(Appearance::SOCIAL)),
            'social.*' => 'nullable|url:https|max:300',
        ]);

        $popular = array_values(array_filter(array_map(trim(...), preg_split('/\R/u', $values['popular'] ?? '') ?: [])));
        if (count($popular) > 8 || collect($popular)->contains(static fn (string $term): bool => mb_strlen($term) < 3 || mb_strlen($term) > 60)) {
            throw ValidationException::withMessages(['popular' => 'Wpisz maksymalnie osiem wyszukiwań po 3–60 znaków, po jednym w wierszu.']);
        }
        $order = $values['order'];
        $sections = array_values(array_intersect($allowedSections, $values['sections'] ?? []));
        usort($sections, static fn (string $left, string $right): int => (int) ($order[$left] ?? 99) <=> (int) ($order[$right] ?? 99));
        Appearance::save(array_replace($values, [
            'popular' => $popular,
            'categories' => array_values(array_intersect(array_keys(Appearance::CATEGORIES), $values['categories'] ?? [])),
            'districts' => array_values(array_intersect(array_keys(Appearance::localAreas()), $values['districts'] ?? [])),
            'sections' => $sections,
            'marketing' => $request->boolean('marketing'),
            'social' => array_filter($values['social'] ?? []),
        ]));
        /** @var User $actor */
        $actor = $request->user();
        AccountAudit::record('admin.appearance.saved', null, $actor);

        return to_route('admin.appearance')->with('notice', 'Zapisano wygląd portalu.');
    }
}
