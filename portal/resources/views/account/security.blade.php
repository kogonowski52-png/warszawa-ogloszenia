<x-layouts.account title="Bezpieczeństwo">
    <x-identity.recovery-codes />
    <section class="panel account-panel">
        <h2>Potwierdzenie tożsamości</h2>
        <p class="meta">Zmiana ustawień bezpieczeństwa i pobranie danych wymagają potwierdzenia tożsamości. Jest ono ważne 10 minut.</p>
        <x-ui.button :href="route('security.confirm')" secondary>Potwierdź tożsamość</x-ui.button>
    </section>
    <section class="panel account-panel">
        <h2>{{ $user->password ? 'Zmiana hasła' : 'Ustawienie hasła' }}</h2>
        <form class="account-form" method="post" action="{{ route('security.password') }}" data-account-form>
            @csrf <x-identity.password /><x-ui.button type="submit">Zapisz hasło</x-ui.button>
        </form>
        <h2 class="form-links">Adres e-mail</h2>
        <p class="meta">{{ $user->email }}</p>
        <form class="account-form" method="post" action="{{ route('security.email') }}" data-account-form>
            @csrf
            <x-ui.field name="email" label="Nowy adres e-mail" type="email" autocomplete="email" required maxlength="254" />
            <x-ui.button type="submit" secondary>Wyślij potwierdzenie</x-ui.button>
        </form>
    </section>
    <section class="panel account-panel">
        <h2>Weryfikacja dwuetapowa</h2>
        @if($user->two_factor_secret)
            <p class="status-tag">Włączona</p>
            <div class="admin-links">
                <form method="post" action="{{ route('factor.regenerate') }}" data-account-form>@csrf <x-ui.button type="submit" secondary>Wygeneruj nowe kody odzyskiwania</x-ui.button></form>
                @cannot('portal-admin')<form method="post" action="{{ route('factor.disable') }}" data-account-form>@csrf @method('DELETE') <x-ui.button type="submit" secondary>Wyłącz weryfikację dwuetapową</x-ui.button></form>@endcannot
            </div>
        @else
            <p class="meta">Do logowania dodaj kod z aplikacji uwierzytelniającej.</p>
            <form method="post" action="{{ route('factor.start') }}" data-account-form>@csrf <x-ui.button type="submit">Skonfiguruj weryfikację dwuetapową</x-ui.button></form>
        @endif
    </section>
    <section class="panel account-panel">
        <h2>Aktywne sesje</h2>
        @forelse($sessions as $entry)
            <p class="history-row">{{ $entry->user_agent ?? 'Przeglądarka' }} @if($entry->id === $currentSession)<strong>· Bieżąca sesja</strong>@endif
                <span class="meta">{{ \Illuminate\Support\Carbon::createFromTimestamp($entry->last_activity, 'Europe/Warsaw')->format('d.m.Y H:i') }}</span>
            </p>
        @empty
            <p class="meta">Brak zapisanych sesji.</p>
        @endforelse
        {{ $sessions->links('components.ui.pagination') }}
        <form class="form-links" method="post" action="{{ route('security.revoke') }}" data-account-form>@csrf <x-ui.button type="submit" secondary>Wyloguj pozostałe urządzenia</x-ui.button></form>
    </section>
    <section class="panel account-panel">
        <h2>Powiązane konta</h2>
        @if($googleLinked)
            <p class="meta">Powiązano konto Google.</p>
            @if($user->password)<form method="post" action="{{ route('google.disconnect') }}" data-account-form>@csrf @method('DELETE') <x-ui.button type="submit" secondary>Odłącz Google</x-ui.button></form>
            @else<p class="meta">Ustaw hasło, aby móc odłączyć Google.</p>@endif
        @elseif(\App\Modules\Identity\GoogleController::enabled())
            <form method="post" action="{{ route('google.link') }}" data-account-form>@csrf <x-ui.button type="submit" secondary>Połącz z Google</x-ui.button></form>
        @else
            <p class="meta">Brak powiązanych kont.</p>
        @endif
    </section>
    <section class="panel account-panel">
        <h2>Twoje dane</h2>
        <form class="form-links" method="post" action="{{ route('security.export') }}">@csrf <x-ui.button type="submit" secondary>Pobierz dane w JSON</x-ui.button></form>
        @cannot('portal-admin')
            <details class="close-account"><summary>Zamknij konto</summary>
                <p>Twoje oferty zostaną ukryte, sesje zakończone, a dane profilu zanonimizowane. Operacja jest nieodwracalna.</p>
                <form class="account-form check-list" method="post" action="{{ route('security.close') }}" data-account-form>
                    @csrf
                    <label><input type="checkbox" name="confirm_close" value="1" required> Potwierdzam zamknięcie konta.</label>
                    <x-ui.button type="submit" secondary class="danger">Zamknij moje konto</x-ui.button>
                </form>
            </details>
        @endcannot
    </section>
</x-layouts.account>
