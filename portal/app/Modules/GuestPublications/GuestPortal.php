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
        $user = $request->user();
        $threads = null;
        if ($owner || ($user && $user->isAvailable() && $user->email_verified_at)) {
            $identities = GuestOwner::query()->select('id')->where(function ($query) use ($owner, $user): void {
                if ($owner) {
                    $query->whereKey($owner->id);
                }
                if ($user && $user->isAvailable() && $user->email_verified_at) {
                    $query->orWhere('claimed_user_id', $user->id);
                }
            });
            $threads = DB::table('guest_publication_threads')->whereNotNull('opened_at')->where(fn ($query) => $query
                ->whereIn('sender_guest_id', $identities)->orWhere(fn ($query) => $query->whereIn('guest_owner_id', $identities)->where('state', '<>', 'pending')))
                ->orderByDesc('updated_at')->orderByDesc('id')->simplePaginate(12, pageName: 'rozmowy');
        }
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
        $request->session()->forget(['guest_publication_access', 'guest_publication_mailbox', 'guest_publication_claim']);
        $request->session()->regenerate(true);

        return to_route('guest.index');
    }

    public function revoke(Request $request): RedirectResponse
    {
        $owner = GuestAccess::mailbox($request);
        abort_unless($owner !== null, 404);
        DB::transaction(static function () use ($owner): void {
            $current = GuestOwner::lock($owner);
            abort_unless($current instanceof GuestOwner, 403);
            $current->forceFill(['access_version' => $current->access_version + 1])->save();
            DB::table('guest_publication_tokens')->where('guest_owner_id', $current->id)
                ->whereNull('closed_at')->update(['closed_at' => now()]);
            GuestOwner::audit($current->id, 'access.revoked', 'mailbox');
        }, 3);

        return $this->end($request)->with('notice', 'Linki i sesje gościa zostały unieważnione.');
    }
}
