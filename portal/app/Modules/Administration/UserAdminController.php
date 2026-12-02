<?php

namespace App\Modules\Administration;

use App\Modules\Identity\AccountAudit;
use App\Modules\Identity\AccountSessions;
use App\Modules\Identity\AccountTokens;
use App\Modules\Identity\Permission;
use App\Modules\Identity\Role;
use App\Modules\Users\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class UserAdminController
{
    public function __construct(private AccountSessions $sessions) {}

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:80'],
            'status' => ['nullable', Rule::in(['active', 'suspended', 'blocked', 'closed'])],
            'type' => ['nullable', Rule::in(['private', 'company'])],
            'verified' => ['nullable', Rule::in(['yes', 'no'])],
            'sort' => ['nullable', Rule::in(['new', 'old', 'name'])],
        ]);
        $private = $request->user()->hasPermission('users.private');
        $query = User::query()->select(['id', 'public_id', 'name', 'account_type', 'status', 'email_verified_at', 'created_at']);
        if ($private) {
            $query->addSelect('email');
        }
        $staff = null;
        if ($private && ! $request->user()->isSuperadmin()) {
            $staff = User::query()->where(static fn ($query) => $query
                ->whereHas('roles.permissions', static fn ($query) => $query->where('permissions.slug', 'portal-admin'))
                ->orWhereHas('permissions', static fn ($query) => $query->where('permissions.slug', 'portal-admin')))
                ->select('users.id');
            $query->selectRaw('CASE WHEN users.id IN ('.$staff->toSql().') THEN 1 ELSE 0 END AS protected_account', $staff->getBindings());
        }
        if (filled($filters['q'] ?? null)) {
            $term = addcslashes($filters['q'], '\\%_').'%';
            $query->where(function ($query) use ($term, $private, $staff): void {
                $query->where('name', 'like', $term);
                if ($private && $staff === null) {
                    $query->orWhere('email', 'like', $term);
                } elseif ($private) {
                    $query->orWhere(static fn ($nested) => $nested->whereNotIn('users.id', $staff)->where('email', 'like', $term));
                }
            });
        }
        $query->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status));
        $query->when($filters['type'] ?? null, fn ($query, $type) => $query->where('account_type', $type));
        if (($filters['verified'] ?? null) === 'yes') {
            $query->whereNotNull('email_verified_at');
        } elseif (($filters['verified'] ?? null) === 'no') {
            $query->whereNull('email_verified_at');
        }
        $sort = $filters['sort'] ?? 'new';
        if ($sort === 'name') {
            $query->orderBy('name');
        }
        $query->orderBy('id', $sort === 'new' ? 'desc' : 'asc');
        AccountAudit::record('admin.users.list', null, $request->user());

        return view('admin.users', [
            'users' => $query->simplePaginate(25)->appends($filters), 'filters' => $filters, 'private' => $private,
            'counts' => DB::table('users')->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status'),
        ]);
    }

    public function show(Request $request, string $publicId): View
    {
        $subject = User::query()->where('public_id', $publicId)->with(['roles.permissions', 'permissions'])->firstOrFail();
        $actor = $request->user();
        $private = $actor->hasPermission('users.private') && (! $subject->hasPermission('portal-admin') || $actor->isSuperadmin());
        if ($private) {
            $subject->load('profile');
        }
        AccountAudit::record('admin.users.view', $subject, $actor);
        $events = DB::table('account_events')->where('subject_id', $subject->id)->orderByDesc('id')->simplePaginate(12);

        return view('admin.user', [
            'subject' => $subject, 'private' => $private, 'events' => $events,
            'roles' => Role::query()->when(! $actor->isSuperadmin(), fn ($query) => $query->whereIn('slug', AccountPolicy::BUSINESS))->orderBy('name')->get(),
            'permissions' => Permission::query()->whereIn('slug', AccountPolicy::DELEGABLE)->orderBy('name')->get()
                ->filter(fn (Permission $permission): bool => $actor->hasPermission($permission->slug)),
            'sessionCount' => DB::table('sessions')->where('user_id', $subject->id)->where('last_activity', '>=', now()->subMinutes((int) config('session.lifetime'))->timestamp)->count(),
        ]);
    }

    public function status(Request $request, string $publicId): RedirectResponse
    {
        $fields = $request->validate(['status' => ['required', Rule::in(['active', 'suspended', 'blocked'])], 'acknowledged' => ['accepted'], 'reason' => ['required', 'string', 'min:10', 'max:400']]);
        $this->operate($request, $publicId, 'users.status', function (User $actor, User $subject) use ($fields): void {
            if ($subject->status === $fields['status']) {
                return;
            }
            $this->preserveSuperadmin($subject, $fields['status'] === 'active');
            $old = $subject->status;
            $subject->status = $fields['status'];
            $this->sessions->revoke($subject);
            DB::table('account_tokens')->where('user_id', $subject->id)->delete();
            AccountAudit::record('admin.user.status', $subject, $actor, ['reason' => $fields['reason'], 'from' => $old, 'to' => $subject->status]);
            $heading = match ($subject->status) {
                'active' => 'Konto zostało odblokowane',
                'suspended' => 'Konto zostało zawieszone',
                default => 'Konto zostało zablokowane',
            };
            AccountTokens::notify($subject->email, $heading, 'W razie pytań skontaktuj się z obsługą portalu.');
        });

        return to_route('admin.users.show', $publicId)->with('notice', 'Zapisano status konta.');
    }

    public function roles(Request $request, string $publicId): RedirectResponse
    {
        $fields = $request->validate(['roles' => ['sometimes', 'array', 'max:9'], 'roles.*' => ['string', 'distinct', Rule::exists('roles', 'slug')],
            'acknowledged' => ['accepted'], 'reason' => ['required', 'string', 'min:10', 'max:400']]);
        $this->operate($request, $publicId, 'users.roles', function (User $actor, User $subject) use ($fields): void {
            $roles = array_values(array_unique([...($fields['roles'] ?? []), $subject->account_type === 'company' ? 'firma' : 'prywatny']));
            if (array_diff($roles, AccountPolicy::BUSINESS) !== []) {
                abort_unless($actor->isSuperadmin() && $subject->email_verified_at && $subject->isAvailable(), 403);
            }
            if (in_array('superadministrator', $roles, true)) {
                abort_unless($subject->two_factor_secret !== null, 403);
            }
            $this->preserveSuperadmin($subject, in_array('superadministrator', $roles, true));
            $previous = $subject->roles->pluck('slug')->all();
            $subject->roles()->sync(Role::query()->whereIn('slug', $roles)->pluck('id')->all());
            $this->sessions->revoke($subject);
            AccountAudit::record('admin.user.roles', $subject, $actor, ['reason' => $fields['reason'], 'from' => $previous, 'to' => $roles]);
            AccountTokens::notify($subject->email, 'Zmieniono role konta', 'Zaloguj się ponownie, aby sprawdzić dostęp do funkcji portalu.');
        });

        return to_route('admin.users.show', $publicId)->with('notice', 'Zapisano role i unieważniono sesje.');
    }

    public function permissions(Request $request, string $publicId): RedirectResponse
    {
        $fields = $request->validate(['permissions' => ['sometimes', 'array', 'max:7'],
            'permissions.*' => ['string', 'distinct', Rule::in(AccountPolicy::DELEGABLE)], 'acknowledged' => ['accepted'], 'reason' => ['required', 'string', 'min:10', 'max:400']]);
        $this->operate($request, $publicId, 'users.permissions', function (User $actor, User $subject) use ($fields): void {
            abort_unless($actor->isSuperadmin() && $subject->hasPermission('portal-admin'), 403);
            $requested = $fields['permissions'] ?? [];
            foreach ($requested as $permission) {
                abort_unless($actor->hasPermission($permission), 403);
            }
            $previous = $subject->permissions->pluck('slug')->all();
            $subject->permissions()->sync(Permission::query()->whereIn('slug', $requested)->pluck('id')->all());
            $this->sessions->revoke($subject);
            AccountAudit::record('admin.user.permissions', $subject, $actor, ['reason' => $fields['reason'], 'from' => $previous, 'to' => $requested]);
        });

        return to_route('admin.users.show', $publicId)->with('notice', 'Zapisano uprawnienia indywidualne i unieważniono sesje.');
    }

    public function revoke(Request $request, string $publicId): RedirectResponse
    {
        $reason = $request->validate(['acknowledged' => ['accepted'], 'reason' => ['required', 'string', 'min:10', 'max:400']])['reason'];
        $this->operate($request, $publicId, 'users.sessions', function (User $actor, User $subject) use ($reason): void {
            $this->sessions->revoke($subject);
            AccountAudit::record('admin.user.sessions', $subject, $actor, ['reason' => $reason]);
            AccountTokens::notify($subject->email, 'Administrator zakończył sesje', 'Możesz zalogować się ponownie, jeśli konto jest aktywne.');
        });

        return to_route('admin.users.show', $publicId)->with('notice', 'Sesje konta zostały unieważnione.');
    }

    /** @param callable(User, User): void $action */
    private function operate(Request $request, string $publicId, string $ability, callable $action): void
    {
        DB::transaction(function () use ($request, $publicId, $ability, $action): void {
            Role::query()->where('slug', 'superadministrator')->lockForUpdate()->firstOrFail();
            $actor = User::query()->lockForUpdate()->findOrFail($request->user()->id);
            $subject = User::query()->where('public_id', $publicId)->lockForUpdate()->firstOrFail();
            abort_unless($actor->isAvailable() && $actor->auth_version === $request->user()->auth_version
                && Gate::forUser($actor)->allows('manage', [$subject, $ability]), 403);
            $action($actor, $subject);
        });
    }

    private function preserveSuperadmin(User $subject, bool $retainsAccess): void
    {
        if (! $retainsAccess && $subject->isSuperadmin() && ! User::query()->whereKeyNot($subject->id)
            ->where('status', 'active')->whereNotNull('email_verified_at')->whereNotNull('two_factor_secret')
            ->whereHas('roles', fn ($query) => $query->where('slug', 'superadministrator'))->exists()) {
            throw ValidationException::withMessages(['reason' => 'Portal musi zachować aktywnego superadministratora.']);
        }
    }
}
