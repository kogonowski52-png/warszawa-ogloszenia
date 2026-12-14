<?php

namespace App\Modules\Security;

use App\Modules\Administration\AdminAudit;
use App\Modules\Users\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

final class RegistrationReview
{
    public const STATES = ['open' => 'Otwarta', 'checking' => 'W weryfikacji', 'held' => 'Wstrzymano weryfikację adresu',
        'released' => 'Zwolniona', 'dismissed' => 'Zamknięta'];

    public function index(Request $request): View
    {
        $filter = $request->validate(['state' => ['nullable', Rule::in(array_keys(self::STATES))],
            'risk' => ['nullable', 'in:review,elevated'], 'page' => ['nullable', 'integer', 'between:1,500']]);
        $rows = DB::table('registration_cases')->when($filter['state'] ?? null, fn ($query, $state) => $query->where('state', $state))
            ->when($filter['risk'] ?? null, fn ($query, $risk) => $query->where('risk', $risk))
            ->latest('id')->simplePaginate(25)->withQueryString();

        return view('admin.registration-cases', compact('rows'));
    }

    public function show(string $case): View
    {
        $row = DB::table('registration_cases as r')->leftJoin('users as u', 'u.id', '=', 'r.subject_id')
            ->where('r.public_id', $case)->firstOrFail(['r.*', 'u.public_id as account', 'u.email_verified_at']);
        $history = DB::table('admin_audit_events')->where(['object_type' => 'registration-risk', 'object_key' => $case])
            ->latest('id')->simplePaginate(20);

        return view('admin.registration-case', compact('row', 'history'));
    }

    public function decide(Request $request, string $case): RedirectResponse
    {
        $input = $request->validate(['action' => 'required|in:checking,held,released,dismissed',
            'reason' => 'required|string|min:12|max:500', 'confirm' => 'accepted']);
        /** @var User $actor */
        $actor = $request->user();
        DB::transaction(static function () use ($case, $input, $actor): void {
            $subject = DB::table('registration_cases')->where('public_id', $case)->firstOrFail(['subject_id'])->subject_id;
            $account = $subject === null ? null : User::query()->lockForUpdate()->find($subject);
            $query = DB::table('registration_cases')->where('public_id', $case);
            $row = (clone $query)->lockForUpdate()->firstOrFail();
            $action = $input['action'];
            abort_unless(match ($row->state) {
                'open' => in_array($action, ['checking', 'dismissed'], true),
                'checking' => in_array($action, ['held', 'released', 'dismissed'], true),
                'held' => $action === 'released',
                default => false,
            }, 409, 'Stan sprawy uległ zmianie.');
            if ($action === 'held') {
                abort_unless($account !== null && $account->id !== $actor->id && $account->isAvailable()
                    && $account->email_verified_at === null && $row->risk === 'elevated', 422,
                    'Wstrzymanie wymaga konkretnego niepotwierdzonego konta i ręcznej weryfikacji.');
            }
            $query->update(['state' => $action, 'hold_until' => $action === 'held' ? now()->addDay() : null, 'updated_at' => now()]);
            AdminAudit::record($actor, 'registration.'.$action, 'registration-risk', $case, ['previous' => $row->state, 'signal' => $row->signal_kind], $input['reason']);
        }, 3);

        return to_route('admin.registrations.show', $case)->with('notice', 'Zapisano decyzję o rejestracji.');
    }
}
