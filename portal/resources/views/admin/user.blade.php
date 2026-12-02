<x-layouts.admin title="Profil użytkownika">
    @php($statuses = ['active' => 'Aktywne', 'suspended' => 'Zawieszone', 'blocked' => 'Zablokowane', 'closed' => 'Zamknięte'])
    <a class="text-link" href="{{ route('admin.users.index') }}">Wróć do listy użytkowników</a>
    <section class="panel account-panel">
        <div class="section-head"><h2>{{ $subject->name }}</h2><span class="status-tag" data-status="{{ $subject->status }}">{{ $statuses[$subject->status] }}</span></div>
        <dl class="details-list">
            <div><dt>Rodzaj konta</dt><dd>{{ $subject->account_type === 'company' ? 'Firmowe' : 'Prywatne' }}</dd></div>
            <div><dt>Weryfikacja adresu</dt><dd>{{ $subject->email_verified_at ? 'Potwierdzony' : 'Niepotwierdzony' }}</dd></div>
            <div><dt>Aktywne sesje</dt><dd>{{ $sessionCount }}</dd></div>
            <div><dt>Role</dt><dd>{{ $subject->roles->pluck('name')->join(', ') ?: 'Brak' }}</dd></div>
            @if($private && $subject->status !== 'closed')
                <div><dt>E-mail</dt><dd>{{ $subject->email }}</dd></div>
                @if($subject->profile?->phone)<div><dt>Telefon</dt><dd>{{ $subject->profile->phone }}</dd></div>@endif
            @endif
        </dl>
    </section>
    @can('manage', [$subject, 'users.status'])
        <section class="panel account-panel">
            <h2>Status konta</h2>
            <form class="account-form" method="post" action="{{ route('admin.users.status', $subject->public_id) }}" data-account-form>
                @csrf
                <div class="field"><label for="new_status">Nowy status</label><select name="status" id="new_status">
                    @foreach($statuses as $value => $label)@if($value !== 'closed')<option value="{{ $value }}" @selected(old('status', $subject->status) === $value)>{{ $label }}</option>@endif @endforeach
                </select></div>
                <x-ui.field name="reason" id="status_reason" label="Uzasadnienie zmiany statusu" required minlength="10" maxlength="400" />
                <label class="operation-confirm"><input type="checkbox" name="acknowledged" value="1" required> Potwierdzam zmianę statusu i zakończenie sesji.</label>
                <x-ui.button type="submit" secondary>Zmień status</x-ui.button>
            </form>
        </section>
    @endcan
    @can('manage', [$subject, 'users.roles'])
        <section class="panel account-panel">
            <h2>Role</h2>
            <form class="account-form" method="post" action="{{ route('admin.users.roles', $subject->public_id) }}" data-account-form>
                @csrf
                <fieldset class="check-list"><legend>Dostępne role</legend>
                    @foreach($roles as $role)
                        @if(!in_array($role->slug, ['prywatny','firma'], true))
                            <label><input type="checkbox" name="roles[]" value="{{ $role->slug }}" @checked($subject->roles->contains('slug', $role->slug))> {{ $role->name }}</label>
                        @endif
                    @endforeach
                </fieldset>
                <x-ui.field name="reason" id="role_reason" label="Uzasadnienie zmiany ról" required minlength="10" maxlength="400" />
                <label class="operation-confirm"><input type="checkbox" name="acknowledged" value="1" required> Potwierdzam zmianę ról i zakończenie sesji.</label>
                <x-ui.button type="submit" secondary>Zapisz role</x-ui.button>
            </form>
        </section>
    @endcan
    @if(auth()->user()->isSuperadmin() && $subject->hasPermission('portal-admin'))
        @can('manage', [$subject, 'users.permissions'])
        <section class="panel account-panel">
            <h2>Uprawnienia indywidualne</h2>
            <form class="account-form" method="post" action="{{ route('admin.users.permissions', $subject->public_id) }}" data-account-form>
                @csrf
                <fieldset class="check-list"><legend>Dodatkowe uprawnienia</legend>
                    @foreach($permissions as $permission)
                        <label><input type="checkbox" name="permissions[]" value="{{ $permission->slug }}" @checked($subject->permissions->contains('slug', $permission->slug))> {{ $permission->name }}</label>
                    @endforeach
                </fieldset>
                <x-ui.field name="reason" id="permission_reason" label="Uzasadnienie zmiany uprawnień" required minlength="10" maxlength="400" />
                <label class="operation-confirm"><input type="checkbox" name="acknowledged" value="1" required> Potwierdzam zmianę uprawnień i zakończenie sesji.</label>
                <x-ui.button type="submit" secondary>Zapisz uprawnienia</x-ui.button>
            </form>
        </section>
        @endcan
    @endif
    @can('manage', [$subject, 'users.sessions'])
        <section class="panel account-panel">
            <h2>Unieważnienie sesji</h2>
            <form class="account-form" method="post" action="{{ route('admin.users.revoke', $subject->public_id) }}" data-account-form>
                @csrf
                <x-ui.field name="reason" id="session_reason" label="Uzasadnienie zakończenia sesji" required minlength="10" maxlength="400" />
                <label class="operation-confirm"><input type="checkbox" name="acknowledged" value="1" required> Potwierdzam zakończenie wszystkich sesji użytkownika.</label>
                <x-ui.button type="submit" secondary>Unieważnij sesje</x-ui.button>
            </form>
        </section>
    @endcan
    @can('admin.audit')
        <section class="panel account-panel">
            <h2>Historia zmian</h2>
            @forelse($events as $event)
                @php($decision = $event->details ? json_decode($event->details, true) : [])
                <div class="history-row"><p>{{ \App\Modules\Identity\AccountAudit::label($event->kind) }} · {{ \Illuminate\Support\Carbon::parse($event->occurred_at, 'UTC')->timezone('Europe/Warsaw')->format('d.m.Y H:i') }}</p>
                    @if(isset($decision['reason']))<p class="meta">{{ $decision['reason'] }}</p>@endif
                </div>
            @empty
                <p class="meta">Brak zdarzeń.</p>
            @endforelse
            {{ $events->links('components.ui.pagination') }}
        </section>
    @endcan
</x-layouts.admin>
