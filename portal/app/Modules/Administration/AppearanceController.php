<?php

namespace App\Modules\Administration;

use App\Modules\Catalog\CatalogTree;
use App\Modules\Core\Appearance;
use App\Modules\Core\HomeController;
use App\Modules\Core\PortalInstallation;
use App\Modules\Identity\AccountAudit;
use App\Modules\Users\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class AppearanceController
{
    public function __construct(private AppearanceVersions $versions) {}

    public function show(): View
    {
        $state = PortalInstallation::state();
        $appearance = AppearanceVersions::working();
        $history = DB::table('portal_appearance_versions')->orderByDesc('id')->simplePaginate(12, ['id', 'operation', 'created_at']);
        $media = DB::table('portal_media')->whereNull('removed_at')->latest('id')->limit(200)->get(['public_id', 'kind', 'label'])->groupBy('kind');

        return view('admin.appearance', compact('appearance', 'state', 'history', 'media'));
    }

    public function save(Request $request): RedirectResponse
    {
        $allowedSections = array_keys(Appearance::SECTIONS);
        $values = $request->validate([
            'intent' => ['nullable', Rule::in(['draft', 'publish'])],
            'version' => 'nullable|integer|min:0',
            'brand_name' => 'sometimes|required|string|min:2|max:70',
            'seo_description' => 'nullable|string|max:250',
            'contact_email' => 'nullable|email:rfc|max:150',
            'operator_name' => 'nullable|string|max:150',
            'colors' => 'nullable|array:'.implode(',', array_keys(BrandColors::LABELS)),
            'colors.*' => 'nullable|regex:/\A#[0-9a-fA-F]{6}\z/',
            'logo_media' => $this->mediaRules('logo'),
            'favicon_media' => $this->mediaRules('favicon'),
            'hero_media' => $this->mediaRules('hero'),
            'banner_media' => $this->mediaRules('banner'),
            'category_media' => 'nullable|array:'.implode(',', array_keys(Appearance::CATEGORIES)),
            'category_media.*' => $this->mediaRules('category'),
            'location_media' => 'nullable|array:'.implode(',', array_keys(Appearance::localAreas())),
            'location_media.*' => $this->mediaRules('location'),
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
        $base = AppearanceVersions::working();
        $settings = array_replace($base, $values, [
            'popular' => $popular,
            'categories' => array_values(array_intersect(array_keys(Appearance::CATEGORIES), $values['categories'] ?? [])),
            'districts' => array_values(array_intersect(array_keys(Appearance::localAreas()), $values['districts'] ?? [])),
            'sections' => $sections,
            'marketing' => $request->boolean('marketing'),
            'social' => array_filter($values['social'] ?? []),
            'colors' => isset($values['colors']) ? BrandColors::validated($values['colors']) : $base['colors'],
        ]);
        unset($settings['intent'], $settings['version'], $settings['order']);
        /** @var User $actor */
        $actor = $request->user();
        $operation = $values['intent'] ?? 'publish';
        $this->versions->write($actor, $settings, $operation, isset($values['version']) ? (int) $values['version'] : null);
        if ($operation === 'publish') {
            AccountAudit::record('admin.appearance.saved', null, $actor);
        }

        return to_route('admin.appearance')->with('notice', $operation === 'draft' ? 'Zapisano wersję roboczą.' : 'Zapisano wygląd portalu.');
    }

    public function preview(Request $request, int $version, HomeController $home, CatalogTree $catalog): View
    {
        $request->attributes->set('portal.appearance.preview', AppearanceVersions::decode(AppearanceVersions::find($version)));

        return $home($request, $catalog);
    }

    public function restore(Request $request, int $version): RedirectResponse
    {
        $fields = $request->validate(['version' => 'required|integer|min:0']);
        $row = AppearanceVersions::find($version);
        /** @var User $actor */
        $actor = $request->user();
        $this->versions->write($actor, AppearanceVersions::decode($row), $row->operation === 'draft' ? 'publish' : 'restore',
            (int) $fields['version'], $version);

        return to_route('admin.appearance')->with('notice', 'Opublikowano wybraną konfigurację portalu.');
    }

    public function defaults(Request $request): RedirectResponse
    {
        $fields = $request->validate(['version' => 'required|integer|min:0']);
        /** @var User $actor */
        $actor = $request->user();
        $this->versions->write($actor, Appearance::defaults(), 'restore', (int) $fields['version']);

        return to_route('admin.appearance')->with('notice', 'Przywrócono wartości domyślne profilu.');
    }

    private function mediaRules(string $kind): array
    {
        return ['nullable', 'ulid', Rule::exists('portal_media', 'public_id')->where('kind', $kind)->whereNull('removed_at')];
    }
}
