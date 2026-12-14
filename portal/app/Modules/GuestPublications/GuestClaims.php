<?php

namespace App\Modules\GuestPublications;

use App\Modules\Administration\AdminAudit;
use App\Modules\Users\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class GuestClaims
{
    public function send(Request $request): RedirectResponse
    {
        $owner = GuestAccess::mailbox($request);
        abort_unless($owner !== null, 404);
        GuestAccess::issue($owner, 'claim', 'claim', $request->user()->id);

        return to_route('guest.index')->with('notice', 'Sprawdź pocztę gościa i potwierdź przypisanie do aktualnego konta.');
    }

    public function review(Request $request): View
    {
        $owner = GuestAccess::claimOwner($request);
        $listings = DB::table('listings')->where('guest_owner_id', $owner->id)->whereNotNull('guest_verified_at')->count();
        $jobs = DB::table('service_requests')->where('guest_owner_id', $owner->id)->whereNotNull('guest_verified_at')->count();

        return view('guest.claim', compact('listings', 'jobs'));
    }

    public function apply(Request $request): RedirectResponse
    {
        $request->validate(['confirm' => ['accepted']]);
        $owner = GuestAccess::claimOwner($request);
        DB::transaction(static function () use ($request, $owner): void {
            $account = GuestOwner::lock($request->user());
            abort_unless($account instanceof User, 403);
            $current = GuestOwner::lock($owner);
            abort_unless($current instanceof GuestOwner, 403);
            $listings = DB::table('listings')->where('guest_owner_id', $current->id)->whereNotNull('guest_verified_at')
                ->update(['owner_id' => $account->id, 'guest_owner_id' => null, 'creation_key' => null,
                    'edit_version' => DB::raw('edit_version + 1'), 'updated_at' => now()]);
            $jobs = DB::table('service_requests')->where('guest_owner_id', $current->id)->whereNotNull('guest_verified_at')
                ->update(['owner_id' => $account->id, 'guest_owner_id' => null, 'guest_origin_id' => $current->id, 'updated_at' => now()]);
            DB::table('request_awards')->where('guest_owner_id', $current->id)
                ->update(['guest_owner_id' => null, 'customer_id' => $account->id]);
            DB::table('request_reports')->where('guest_owner_id', $current->id)
                ->update(['guest_owner_id' => null, 'reporter_id' => $account->id]);
            DB::table('request_contact_permissions')->whereIn('request_id', DB::table('service_requests')
                ->where('guest_origin_id', $current->id)->select('id'))->whereNull('revoked_at')->update(['revoked_at' => now()]);
            $current->forceFill(['claimed_user_id' => $account->id, 'claimed_at' => now(), 'access_version' => $current->access_version + 1])->save();
            DB::table('guest_publication_tokens')->where('guest_owner_id', $current->id)->whereNull('closed_at')->update(['closed_at' => now()]);
            GuestOwner::audit($current->id, 'claim.completed', 'claim', $account->id);
            AdminAudit::record($account, 'guest.claim.completed', 'guest', (string) $current->id, ['listings' => $listings, 'jobs' => $jobs]);
        }, 3);
        $request->session()->forget(['guest_publication_access', 'guest_publication_mailbox', 'guest_publication_claim', 'guest_publication_drafts']);
        $request->session()->regenerate(true);

        return to_route('account')->with('notice', 'Potwierdzone publikacje przypisano do Twojego konta.');
    }
}
