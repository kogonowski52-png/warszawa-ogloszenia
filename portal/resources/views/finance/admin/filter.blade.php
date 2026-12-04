<form method="get" class="finance-filter">
    <label>Miesiąc <input name="month" type="month" value="{{ $month }}" required></label>
    <label>Zbiór danych
        <select name="mode">
            @foreach(['LIVE'=>'Produkcja', 'SANDBOX'=>'Sandbox operatora', 'AUTOMATED_TEST'=>'Testy automatyczne'] as $value=>$label)
                <option value="{{ $value }}" @selected($mode === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </label>
    <x-ui.button type="submit" secondary>Pokaż</x-ui.button>
</form>
