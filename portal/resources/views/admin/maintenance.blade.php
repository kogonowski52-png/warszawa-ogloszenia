<x-layouts.admin title="Tryb konserwacji">
    <form class="panel account-form" method="post" action="{{ route('admin.maintenance.save') }}">
        @csrf
        <h2>Dostęp publiczny</h2>
        <p>W czasie przerwy strona publiczna zwraca HTTP 503. Dostęp administracji wymaga dotychczasowych uprawnień i 2FA. Harmonogram i weryfikowane webhooki nadal obsługują rozliczenia.</p>
        <label>Stan
            <select name="enabled">
                <option value="0" @selected(!old('enabled', $state->maintenance_enabled))>Portal dostępny</option>
                <option value="1" @selected(old('enabled', $state->maintenance_enabled))>Przerwa techniczna</option>
            </select>
        </label>
        <label>Komunikat dla odwiedzających <textarea name="message" rows="4" maxlength="500">{{ old('message', $state->maintenance_message) }}</textarea></label>
        <x-ui.field name="end" type="datetime-local" label="Planowane zakończenie (czas polski)" :value="$state->maintenance_ends_at ? \Illuminate\Support\Carbon::parse($state->maintenance_ends_at, 'UTC')->timezone('Europe/Warsaw')->format('Y-m-d\TH:i') : ''" />
        <x-ui.button type="submit">Zapisz tryb konserwacji</x-ui.button>
    </form>
</x-layouts.admin>
