<?php

namespace App\Modules\GuestPublications;

use App\Modules\Listings\Listing;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class GuestPortal
{
    public function index(Request $request): View
    {
        $owner = GuestAccess::mailbox($request);
        $listings = $owner ? Listing::query()->where('guest_owner_id', $owner->id)->whereNotNull('guest_verified_at')
            ->orderByDesc('id')->simplePaginate(12, pageName: 'ogloszenia') : null;
        $jobs = $owner ? DB::table('service_requests')->where('guest_owner_id', $owner->id)->whereNotNull('guest_verified_at')
            ->orderByDesc('id')->simplePaginate(12, pageName: 'zlecenia') : null;
        $threads = $owner ? DB::table('guest_publication_threads')->whereNotNull('opened_at')->where(fn ($query) => $query
            ->where('sender_guest_id', $owner->id)->orWhere(fn ($query) => $query->where('guest_owner_id', $owner->id)->where('state', '<>', 'pending')))
            ->orderByDesc('updated_at')->orderByDesc('id')->simplePaginate(12, pageName: 'rozmowy') : null;
        $drafts = $request->session()->get('guest_publication_drafts', []);
        $resume = [];
        foreach (array_keys($drafts) as $scope) {
            if ($drafts[$scope]['until'] > now()->timestamp) {
                $row = GuestAccess::resource($scope, $drafts[$scope]['owner']);
                if ($row && $row->guest_verified_at === null) {
                    $resume[] = ['kind' => explode(':', $scope)[0], 'id' => $row->public_id];
                }
            }
        }

        return view('guest.index', compact('owner', 'listings', 'jobs', 'resume', 'threads'));
    }

    public function recover(Request $request): RedirectResponse
    {
        $email = GuestForms::email($request);
        $owner = GuestOwner::query()->where('active_email_digest', GuestOwner::digest($email))->whereNotNull('email_verified_at')->first();
        if ($owner?->isAvailable()) {
            GuestAccess::issue($owner, 'recover', 'mailbox');
        }

        return to_route('guest.index')->with('notice', GuestAccess::GENERIC);
    }

    public function token(Request $request): View
    {
        abort_if(app()->isProduction() && ! $request->isSecure(), 404);

        return view('guest.token');
    }

    public function exchange(Request $request): RedirectResponse
    {
        abort_if(app()->isProduction() && ! $request->isSecure(), 404);
        $code = $request->validate(['token' => ['required', 'string', 'regex:/\A[A-Za-z0-9]{48}\z/D']])['token'];
        try {
            $token = GuestAccess::exchange($request, $code);
        } catch (NotFoundHttpException) {
            return to_route('guest.index')->withErrors(['token' => 'Link wygasł lub został wykorzystany. Zamów nowy link.']);
        }
        $notice = $token->purpose === 'verify'
            ? 'Adres e-mail potwierdzony. Sprawdź treść i przekaż publikację do moderacji.'
            : 'Dostęp do panelu jest aktywny w tej przeglądarce.';

        return match (explode(':', $token->scope)[0]) {
            'listing' => to_route('guest.listing.panel', $token->public_id)->with('notice', $notice),
            'request' => to_route('guest.job.panel', $token->public_id)->with('notice', $notice),
            'thread' => to_route('guest.conversation.show', $token->public_id)->with('notice', $notice),
            'claim' => to_route('guest.claim.review'),
            default => to_route('guest.index')->with('notice', $notice),
        };
    }

    public function end(Request $request): RedirectResponse
    {
        $request->session()->forget(['guest_publication_access', 'guest_publication_claim']);
        $request->session()->regenerate(true);

        return to_route('guest.index');
    }
}
