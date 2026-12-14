<?php

namespace App\Modules\Administration;

use App\Modules\Core\PortalInstallation;
use App\Modules\Core\PortalMenu;
use App\Modules\Users\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class AppearanceMenuController
{
    public function show(Request $request): View
    {
        $area = $request->query('area', 'main');
        abort_unless(is_string($area) && isset(PortalMenu::AREAS[$area]), 404);
        $rows = AppearanceVersions::working()['menu'][$area] ?? PortalMenu::defaults($area);
        $state = PortalInstallation::state();
        $version = (int) ($state->appearance_draft ?? $state->appearance_version);

        return view('admin.appearance-menu', compact('area', 'rows', 'state', 'version'));
    }

    public function save(Request $request, AppearanceVersions $versions): RedirectResponse
    {
        $fields = $request->validate([
            'area' => ['required', Rule::in(array_keys(PortalMenu::AREAS))],
            'version' => 'required|integer|min:0',
            'intent' => ['required', Rule::in(['save', 'defaults'])],
            'rows' => 'required_if:intent,save|array|max:8',
            'rows.*' => 'array:label,target,argument,visible,order',
            'rows.*.label' => 'nullable|string|max:36',
            'rows.*.target' => ['nullable', Rule::in(array_keys(PortalMenu::TARGETS))],
            'rows.*.visible' => 'required|in:all,guest,user,hidden',
            'rows.*.argument' => 'nullable|string|max:300',
            'rows.*.order' => 'required|integer|between:1,99',
        ]);
        $settings = AppearanceVersions::working();
        $area = $fields['area'];
        if ($fields['intent'] === 'defaults') {
            unset($settings['menu'][$area]);
        } else {
            $rows = [];
            foreach ($fields['rows'] as $key => $row) {
                if (($row['label'] ?? null) === null && ($row['target'] ?? null) === null) {
                    continue;
                }
                if (! isset($row['label'], $row['target']) || PortalMenu::url($row['target'], $row['argument'] ?? null) === null) {
                    throw ValidationException::withMessages(['rows.'.$key => 'Podaj etykietę i działający cel dla pozycji '.((int) $key + 1).'.']);
                }
                $rows[] = [
                    'label' => $row['label'], 'target' => $row['target'], 'visible' => $row['visible'],
                    'argument' => in_array($row['target'], ['category', 'location', 'external', 'cms-page'], true) ? $row['argument'] : null,
                    'order' => (int) $row['order'],
                ];
            }
            if ($area === 'mobile' && count($rows) > 5) {
                throw ValidationException::withMessages(['rows' => 'Menu mobilne mieści maksymalnie pięć pozycji.']);
            }
            usort($rows, static fn (array $left, array $right): int => $left['order'] <=> $right['order']);
            $settings['menu'][$area] = $rows;
        }
        /** @var User $actor */
        $actor = $request->user();
        $versions->write($actor, $settings, 'draft', (int) $fields['version']);

        return to_route('admin.menu', ['area' => $area])->with('notice', 'Zapisano menu w szkicu wyglądu.');
    }
}
