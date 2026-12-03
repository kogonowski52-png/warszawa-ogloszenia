<x-layouts.account title="Ustawienia powiadomień" focus-mode>
    <section class="panel account-panel"><h2>Kanały i częstotliwość</h2>
        <p class="meta">Wiadomości bezpieczeństwa są wysyłane niezależnie od preferencji i zgód handlowych.</p>
        <form method="post" action="{{ route('notifications.save') }}" class="notice-preferences">@csrf
            @foreach(\App\Modules\Notifications\NotificationPreferences::TOPICS as $key=>$label)
                <fieldset><legend>{{ $label }}</legend>
                    <label class="operation-confirm"><input type="checkbox" name="topics[{{ $key }}][in_app]" value="1" @checked($settings[$key]['in_app'])> W portalu</label>
                    <label>E-mail<select name="topics[{{ $key }}][email]" aria-label="E-mail · {{ $label }}">
                        @foreach(\App\Modules\Notifications\NotificationPreferences::FREQUENCIES as $mode=>$text)<option value="{{ $mode }}" @selected($settings[$key]['email'] === $mode)>{{ $text }}</option>@endforeach
                    </select></label>
                </fieldset>
            @endforeach
            <p class="meta">Zgody handlowe pozostają w sekcji prywatności. Ustawienia przyszłych kanałów zaczynają obowiązywać po ich uruchomieniu.</p>
            <div class="wizard-actions"><x-ui.button type="submit">Zapisz ustawienia</x-ui.button><x-ui.button :href="route('account.preferences')" secondary>Zgody i prywatność</x-ui.button></div>
        </form>
    </section>
</x-layouts.account>
