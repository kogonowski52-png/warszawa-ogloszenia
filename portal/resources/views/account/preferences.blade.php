<x-layouts.account title="Prywatność i powiadomienia">
    <section class="panel account-panel">
        <form class="account-form" method="post" action="{{ route('account.preferences.save') }}" data-account-form>
            @csrf
            <fieldset class="check-list">
                <legend>Profil publiczny</legend>
                <label><input type="checkbox" name="is_public" value="1" @checked($user->profile?->is_public)> Pokaż nazwę, zdjęcie, opis i ogłoszenia w profilu publicznym.</label>
                <label><input type="checkbox" name="show_location" value="1" @checked($user->profile?->show_location)> Pokaż preferowaną lokalizację w profilu publicznym.</label>
            </fieldset>
            <fieldset class="check-list">
                <legend>Powiadomienia</legend>
                <label><input type="checkbox" name="email_activity" value="1" @checked($user->profile?->email_activity ?? true)> Powiadomienia e-mail o aktywności.</label>
                <label><input type="checkbox" name="email_messages" value="1" @checked($user->profile?->email_messages ?? true)> Powiadomienia e-mail o nowych wiadomościach.</label>
                <p class="meta">Wiadomości bezpieczeństwa są wysyłane niezależnie od preferencji. Preferencje aktywności i wiadomości zostaną wykorzystane po uruchomieniu tych funkcji.</p>
            </fieldset>
            <fieldset class="check-list">
                <legend>Zgody marketingowe</legend>
                <label><input type="checkbox" name="marketing_email" value="1" @checked($marketingEmail)> Zgadzam się na kontakt marketingowy e-mailem.</label>
                @if($user->profile?->phone)
                    <label><input type="checkbox" name="marketing_phone" value="1" @checked($marketingPhone)> Zgadzam się na kontakt marketingowy telefonicznie.</label>
                @endif
            </fieldset>
            <x-ui.button type="submit">Zapisz preferencje</x-ui.button>
        </form>
    </section>
    <section class="panel account-panel">
        <h2>Historia zgód</h2>
        @forelse($history as $consent)
            <p class="history-row">{{ ['terms' => 'Regulamin', 'privacy' => 'Polityka prywatności', 'marketing_email' => 'Marketing e-mail', 'marketing_phone' => 'Marketing telefoniczny'][$consent->kind] ?? $consent->kind }}
                · {{ $consent->granted ? 'Potwierdzono' : 'Brak zgody' }} · {{ $consent->document_version }}
                · {{ \Illuminate\Support\Carbon::parse($consent->occurred_at, 'UTC')->timezone('Europe/Warsaw')->format('d.m.Y H:i') }}
            </p>
        @empty
            <p class="meta">Brak zapisów zgód.</p>
        @endforelse
        {{ $history->links('components.ui.pagination') }}
    </section>
</x-layouts.account>
