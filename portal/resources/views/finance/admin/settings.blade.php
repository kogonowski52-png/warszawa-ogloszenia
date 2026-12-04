<section class="panel finance-form finance-section">
    <div class="finance-heading"><div><h2>Operatorzy płatności</h2><p>Dane dostępowe w konfiguracji prywatnej środowiska.</p></div><span class="finance-mode">Tryb {{ $runtime }}</span></div>
    <ul class="finance-list">
        @foreach(['p24'=>'Przelewy24','payu'=>'PayU','test'=>'Operator testowy'] as $code=>$label)
            <li><strong>{{ $label }}</strong> · {{ isset($data[$code]) ? 'Dostępny w aktywnym trybie' : 'Niedostępny w aktywnym trybie' }}</li>
        @endforeach
    </ul>
    <form method="post" class="account-form" action="{{ route('admin.finance.mutate','settings') }}">@csrf
        <div class="finance-fields">
            <label>Domyślny operator <select name="operator"><option value="p24" @selected($settings['operator'] === 'p24')>Przelewy24</option><option value="payu" @selected($settings['operator'] === 'payu')>PayU</option></select></label>
            <x-ui.field name="expiry_minutes" type="number" label="Termin zapłaty w minutach" min="5" max="30" :value="$settings['expiry_minutes']" required />
            <x-ui.field name="refund_second_gross" type="number" label="Próg drugiej akceptacji zwrotu w groszach" min="1" :value="$settings['refund_second_gross']" required />
        </div>
        <fieldset><legend>Prefiksy numeracji dokumentów</legend>
            <div class="finance-fields">@foreach(\App\Modules\Finance\Documents::LABELS as $kind=>$label)
                <label>{{ $label }} <input name="prefixes[{{ $kind }}]" value="{{ $settings['prefixes'][$kind] }}" pattern="[A-Z]{1,6}" maxlength="6" required></label>
            @endforeach</div>
        </fieldset>
        <x-ui.button type="submit">Zapisz ustawienia</x-ui.button>
    </form>
</section>
