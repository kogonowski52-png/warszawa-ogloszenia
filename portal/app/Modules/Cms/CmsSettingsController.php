<?php

namespace App\Modules\Cms;

use App\Modules\Users\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

final class CmsSettingsController
{
    public function index(): View
    {
        $settings = Cms::settings();
        $tokens = DB::table('cms_tokens')->orderByDesc('id')->simplePaginate(20, ['public_id', 'label', 'scopes', 'expires_at', 'revoked_at', 'used_at']);

        return view('cms.admin.settings', compact('settings', 'tokens'));
    }

    public function save(Request $request): RedirectResponse
    {
        $fields = $request->validate(['comments' => 'required|boolean', 'newsletter' => 'required|boolean', 'api' => 'required|boolean', 'import' => 'required|boolean', 'legal' => 'nullable|boolean']);
        $actor = Cms::operator($request);
        $fields['legal'] = $actor->can('cms.legal') ? (bool) ($fields['legal'] ?? false) : (bool) (Cms::settings()['legal'] ?? false);
        DB::table('cms_settings')->where('id', 1)->update(['options' => Cms::json($fields)]);
        Cms::audit('settings.update', actor: $actor);

        return to_route('admin.cms.settings')->with('notice', 'Zapisano ustawienia CMS.');
    }

    public function issue(Request $request): View
    {
        $fields = $request->validate(['label' => 'required|string|max:85', 'owner' => 'required|ulid', 'days' => 'required|integer|between:1,90',
            'scopes' => 'required|array|list|between:1,4', 'scopes.*' => ['required', 'distinct', Rule::in(CmsIntegration::SCOPES)]]);
        $owner = User::query()->where('public_id', $fields['owner'])->where('status', 'active')->firstOrFail();
        abort_unless($owner->hasVerifiedEmail() && $owner->can('cms.author'), 422, 'Wybierz zweryfikowane konto autora.');
        $secret = 'cm15_'.Str::random(64);
        $identifier = (string) Str::ulid();
        DB::table('cms_tokens')->insert(['public_id' => $identifier, 'owner_id' => $owner->id, 'digest' => hash('sha256', $secret),
            'label' => $fields['label'], 'scopes' => Cms::json($fields['scopes']), 'expires_at' => now()->addDays((int) $fields['days']), 'created_at' => now()]);
        Cms::audit('api.token_issued', actor: Cms::operator($request), detail: $identifier);

        return view('cms.admin.secret', compact('secret'));
    }

    public function revoke(Request $request, string $token): RedirectResponse
    {
        DB::table('cms_tokens')->where('public_id', $token)->whereNull('revoked_at')->update(['revoked_at' => now()]);
        Cms::audit('api.token_revoked', actor: Cms::operator($request), detail: $token);

        return to_route('admin.cms.settings')->with('notice', 'Unieważniono token integracji.');
    }
}
