<?php

namespace App\Modules\Administration;

use App\Modules\Catalog\CatalogTree;
use App\Modules\Core\HomepageSections;
use App\Modules\Core\PortalInstallation;
use App\Modules\Users\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class HomepageController
{
    public function show(CatalogTree $catalog): View
    {
        $appearance = AppearanceVersions::working();
        $sections = $appearance['homepage'] ?? HomepageSections::defaults($appearance);
        $state = PortalInstallation::state();
        $version = (int) ($state->appearance_draft ?? $state->appearance_version);
        $categories = $catalog->roots();
        $locations = $catalog->places();
        $editorialCategories = DB::table('cms_categories')->where('visible', true)->orderBy('position')->limit(250)->pluck('label', 'slug');

        return view('admin.homepage', compact('sections', 'state', 'version', 'categories', 'locations', 'editorialCategories'));
    }

    public function save(Request $request, AppearanceVersions $versions, CatalogTree $catalog): RedirectResponse
    {
        $fields = $request->validate([
            'version' => 'required|integer|min:0',
            'intent' => ['required', Rule::in(['save', 'defaults'])],
            'sections' => 'required|array:'.implode(',', array_keys(HomepageSections::LABELS)),
            'sections.*' => 'array:enabled,order,heading,limit,layout,source,category,location,editorial_category,editorial_pick,featured_only',
            'sections.*.enabled' => 'nullable|boolean',
            'sections.*.order' => 'required|integer|between:1,99',
            'sections.*.heading' => 'nullable|string|max:72',
            'sections.*.limit' => 'nullable|integer|between:1,8',
            'sections.*.layout' => 'nullable|in:grid,list',
            'sections.*.source' => 'nullable|in:latest,popular,company',
            'sections.*.category' => ['nullable', Rule::in($catalog->roots()->pluck('slug')->all())],
            'sections.*.location' => ['nullable', Rule::in($catalog->places()->pluck('slug')->all())],
            'sections.*.editorial_category' => ['nullable', Rule::exists('cms_categories', 'slug')->where('visible', true)],
            'sections.*.editorial_pick' => 'nullable|ulid',
            'sections.*.featured_only' => 'nullable|boolean',
        ]);
        $appearance = AppearanceVersions::working();
        if ($fields['intent'] === 'save') {
            $sections = $fields['sections'];
            if (! ($sections['hero']['enabled'] ?? false) && ! ($sections['search']['enabled'] ?? false)) {
                throw ValidationException::withMessages(['sections' => 'Włącz hero lub wyszukiwarkę, aby strona miała nagłówek i wejście do katalogu.']);
            }
            $listedSeparately = array_filter(array_intersect_key($sections, array_flip(['companies', 'local-companies', 'jobs'])), static fn (array $row): bool => (bool) ($row['enabled'] ?? false));
            if (($sections['local-business']['enabled'] ?? false) && $listedSeparately !== []) {
                throw ValidationException::withMessages(['sections' => 'Wybierz wspólną sekcję firm i zleceń albo jej osobne bloki.']);
            }
            if (($sections['companies']['enabled'] ?? false) && ($sections['local-companies']['enabled'] ?? false)) {
                throw ValidationException::withMessages(['sections' => 'Wybierz polecane firmy albo katalog lokalnych firm.']);
            }
            uasort($sections, static fn (array $a, array $b): int => (int) $a['order'] <=> (int) $b['order']);
            $appearance['homepage'] = $sections;
        } else {
            unset($appearance['homepage']);
        }
        /** @var User $actor */
        $actor = $request->user();
        $versions->write($actor, $appearance, 'draft', (int) $fields['version']);

        return to_route('admin.homepage')->with('notice', 'Zapisano sekcje w szkicu wyglądu.');
    }
}
