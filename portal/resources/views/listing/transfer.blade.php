<x-layouts.account title="Import i eksport ogłoszeń">
    <section class="panel account-panel">
        <h2>Eksport własnych danych</h2>
        <div class="wizard-actions"><x-ui.button :href="route('listings.export',['format'=>'csv'])" secondary>Pobierz CSV</x-ui.button>
            <x-ui.button :href="route('listings.export',['format'=>'json'])" secondary>Pobierz JSON</x-ui.button></div>
    </section>
    <section class="panel account-panel">
        <h2>Import szkiców z CSV</h2>
        <p class="meta">Plik UTF-8 do 256 KB i 100 wierszy. Użyj separatora przecinka i nagłówków: <code>kind,category,title,description,price_mode,location</code>. Dodaj <code>price,price_to,parameters</code> stosownie do kategorii. Zdjęcia dodasz w kreatorze.</p>
        <form class="account-form" method="post" action="{{ route('listings.import.preview') }}" enctype="multipart/form-data" data-account-form>
            @csrf <x-ui.field name="file" label="Plik CSV" type="file" accept=".csv,text/csv" required />
            <x-ui.button type="submit">Sprawdź plik</x-ui.button>
        </form>
    </section>
    @if($preview)
        <section class="panel account-panel">
            <h2>Weryfikacja importu</h2>
            <p>{{ count($preview['accepted']) }} poprawnych wierszy · {{ count($preview['issues']) }} pominiętych</p>
            @foreach($preview['issues'] as $line=>$error)<p class="history-row">Wiersz {{ $line }} · {{ $error }}</p>@endforeach
            @foreach(array_slice($preview['accepted'],0,12) as $accepted)<p class="history-row">Wiersz {{ $accepted['line'] }} · {{ $accepted['data']['title'] }}</p>@endforeach
            @if($preview['accepted'])
                <form method="post" action="{{ route('listings.import',$preview['id']) }}">@csrf <x-ui.button type="submit">Utwórz pierwszą partię szkiców</x-ui.button></form>
            @endif
        </section>
    @endif
    @if(session('import_continue'))
        <form class="panel account-panel" method="post" action="{{ route('listings.import',session('import_continue')) }}">@csrf <x-ui.button type="submit">Przetwórz następną partię</x-ui.button></form>
    @endif
</x-layouts.account>
