<x-layouts.admin title="Import lokalizacji">
    <a class="text-link" href="{{ route('admin.catalog.tree',['surface'=>'location']) }}">Wróć do lokalizacji</a>
    <section class="panel account-panel">
        <h2>Import partii JSON</h2>
        <p class="meta">Do 40 węzłów. Użyj pól name, slug, kind, state i sort_order. Istniejący rekord aktualizuj z jego ID. Współrzędne podaj parami i wskaż ich źródło.</p>
        <form method="post" action="{{ route('admin.catalog.import.run') }}" class="account-form">
            @csrf
            <x-ui.field name="contents" id="location-import" type="textarea" label="Dane lokalizacji" :value="$contents ?? ''" rows="10" required />
            @if($rows)
                <p role="status">Sprawdzono {{ count($rows) }} lokalizacji.</p><ul>@foreach($rows as $node)<li>{{ $node['name'] }} · {{ $node['slug'] }}</li>@endforeach</ul>
                <label class="operation-confirm"><input type="checkbox" value="1" name="confirm"> Potwierdzam zapis partii</label>
                <button class="btn" type="submit" name="mode" value="apply">Zastosuj import</button>
            @endif
            <button type="submit" class="btn secondary" name="mode" value="preview">Sprawdź dane</button>
        </form>
    </section>
</x-layouts.admin>
