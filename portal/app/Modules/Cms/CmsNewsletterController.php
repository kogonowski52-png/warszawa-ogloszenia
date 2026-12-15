<?php

namespace App\Modules\Cms;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class CmsNewsletterController
{
    public function form(Request $request): View
    {
        $subscription = CmsNewsletter::session($request);
        $categories = DB::table('cms_categories')->where('visible', true)->orderBy('position')->limit(60)->pluck('label', 'id');
        $locations = DB::table('locations')->where('is_active', true)->orderBy('name')->limit(160)->pluck('name', 'id');

        return view('cms.newsletter', compact('subscription', 'categories', 'locations'));
    }

    public function subscribe(Request $request): RedirectResponse
    {
        $input = $request->validate(['email' => 'required|email:rfc|max:254', 'consent' => 'accepted', 'website' => 'nullable|string|max:140']);
        if (empty($input['website'])) {
            [$themes,$locations] = $this->choices($request);
            CmsNewsletter::subscribe($input['email'], $themes, $locations);
        }

        return to_route('cms.newsletter.form')->with('notice', 'Jeżeli zapis jest dostępny dla tego adresu, otrzymasz wiadomość potwierdzającą.');
    }

    public function token(Request $request): View
    {
        abort_if(app()->isProduction() && ! $request->isSecure(), 404);

        return view('cms.newsletter-token');
    }

    public function exchange(Request $request): RedirectResponse
    {
        abort_if(app()->isProduction() && ! $request->isSecure(), 404);
        $input = $request->validate(['token' => 'required|string|regex:/\A[A-Za-z0-9]{48}\z/D']);
        try {
            $row = CmsNewsletter::exchange($request, $input['token']);
        } catch (NotFoundHttpException) {
            return to_route('cms.newsletter.form')->withErrors(['token' => 'Link wygasł lub został wcześniej wykorzystany.']);
        }

        return to_route('cms.newsletter.form')->with('notice', $row->unsubscribed_at ? 'Zapis został wycofany.' : 'Potwierdzono ustawienia newslettera.');
    }

    public function preferences(Request $request): RedirectResponse
    {
        $intent = $request->validate(['intent' => 'required|in:preferences,unsubscribe'])['intent'];
        [$themes,$locations] = $this->choices($request);
        CmsNewsletter::setPreferences($request, $themes, $locations, $intent === 'unsubscribe');

        return to_route('cms.newsletter.form')->with('notice', $intent === 'unsubscribe' ? 'Zapis został wycofany.' : 'Zapisano preferencje.');
    }

    private function choices(Request $request): array
    {
        $fields = $request->validate(['themes' => 'nullable|array|list|max:12', 'themes.*' => ['required', 'integer', 'distinct', Rule::exists('cms_categories', 'id')->where('visible', true)],
            'locations' => 'nullable|array|list|max:12', 'locations.*' => ['required', 'integer', 'distinct', Rule::exists('locations', 'id')->where('is_active', true)]]);

        return [array_map('intval', $fields['themes'] ?? []), array_map('intval', $fields['locations'] ?? [])];
    }
}
