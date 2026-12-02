<x-layouts.admin title="Raporty wyszukiwania">
    <form method="get" action="{{ route('admin.search') }}" class="admin-links">
        <label>Okres<select name="days">@foreach([7,30,90] as $days)<option value="{{ $days }}" @selected($days===$range)>{{ $days }} dni</option>@endforeach</select></label>
        <x-ui.button type="submit" secondary>Pokaż okres</x-ui.button>
    </form>
    <dl class="stats">
        <div><dt>Wyszukiwania</dt><dd>{{ $report->get('all')?->first()?->total ?? 0 }}</dd></div>
        <div><dt>Bez wyników</dt><dd>{{ $report->get('all')?->first()?->empty_hits ?? 0 }}</dd></div>
        <div><dt>Średni czas zapytania</dt><dd>{{ $report->get('all')?->first()?->average_ms ?? '—' }} ms</dd></div>
        <div><dt>Zapisane wyszukiwania</dt><dd>{{ $saved }}</dd></div>
    </dl>
    <div class="catalog-admin-report">
        @foreach(['query'=>'Frazy','category'=>'Kategorie','location'=>'Lokalizacje','filter'=>'Użyte filtry','click'=>'Kliknięcia wyników','suggestion'=>'Podpowiedzi'] as $key=>$label)
            <section class="panel account-panel"><h2>{{ $label }}</h2><dl>
                @forelse($report->get($key,collect())->take(12) as $row)
                    <div><dt>{{ $row->metric_key }}</dt><dd>{{ $row->total }} @if($row->empty_hits) · {{ $row->empty_hits }} bez wyników @endif</dd></div>
                @empty<div><dt>Brak danych w wybranym okresie</dt><dd>—</dd></div>@endforelse
            </dl></section>
        @endforeach
        <section class="panel account-panel"><h2>Dostępne promienie</h2>
            <form class="account-form" method="post" action="{{ route('admin.search.settings') }}">
                @csrf<x-ui.field name="radii" id="admin-radii" label="Odległości w km, rozdzielone przecinkami" :value="implode(', ',$radii)" required />
                <x-ui.button type="submit">Zapisz promienie</x-ui.button>
            </form>
        </section>
        <section class="panel account-panel"><h2>Synonimy i propozycje redakcji</h2>
            <p class="meta">{{ count($synonyms) }} fraz w słowniku · {{ $editorial->count() }} propozycji redakcji</p>
            <form class="account-form" method="post" action="{{ route('admin.search.suggestion') }}">
                @csrf
                <label>Rodzaj<select name="type"><option value="editorial">Propozycja redakcji</option><option value="synonym">Synonim</option></select></label>
                <x-ui.field name="label" id="admin-search-phrase" label="Fraza" maxlength="80" required />
                <x-ui.field name="equivalents" id="admin-search-synonyms" label="Warianty po średniku" maxlength="350" />
                <x-ui.button type="submit">Zapisz podpowiedź</x-ui.button>
            </form>
        </section>
    </div>
</x-layouts.admin>
