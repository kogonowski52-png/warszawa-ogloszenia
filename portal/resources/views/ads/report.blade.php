<x-dynamic-component :component="$campaign ? 'layouts.account' : 'layouts.admin'" title="Raport reklamowy">
    <div class="ads-account">
        <header class="ads-panel-head"><div><h2>{{ $campaign?->name ?? 'Wszystkie kampanie' }}</h2>
            <p>Stan agregatu {{ $state->updated_at ? \App\Modules\Advertising\Ads::warsaw($state->updated_at) : 'po pierwszym przetworzeniu' }}. Widoczność to co najmniej 50% przez jedną sekundę.</p></div>
            <x-ui.button :href="request()->url().'?'.http_build_query($range+['format'=>'csv'])" secondary>Pobierz CSV</x-ui.button></header>
        <form method="get" class="panel ads-section account-form"><div class="ads-grid">
            <label>Od dnia<input type="date" name="from" value="{{ $range['from'] }}" required></label>
            <label>Do dnia<input type="date" name="until" value="{{ $range['until'] }}" required></label></div>
            <x-ui.button type="submit">Zastosuj zakres</x-ui.button></form>
        <div class="ads-metrics">
            @foreach(['loaded'=>'Załadowania','visible'=>'Widoczne przed korektami','units'=>'Kwalifikowane po korektach','raw_clicks'=>'Zaobserwowane kliknięcia', 'clicks'=>'Zaakceptowane kliknięcia', 'rejected_clicks'=>'Odrzucone kliknięcia','invalid'=>'Odrzucenia i korekty','ctr'=>'CTR (%)','ecpm'=>'eCPM (zł)','ecpc'=>'eCPC (zł)'] as $key=>$label)
                <div class="panel"><span>{{ $label }}</span><strong>{{ $totals[$key] === null ? '—' : number_format($totals[$key], in_array($key,['ctr','ecpm','ecpc'],true) ? 2 : 0, ',', ' ') }}</strong></div>
            @endforeach
        </div>
        <section class="panel ads-section">
            <h2>Wyniki według powierzchni i kontekstu</h2>
            <p class="meta">eCPM i eCPC wykorzystują koszt emisji CPM. CSV zawiera identyfikatory kreacji, kategorii i lokalizacji oraz do 25 000 wierszy w wybranym zakresie.</p>
            <div class="ads-table" tabindex="0" role="region" aria-label="Wyniki reklam">
                <table><thead><tr>@foreach(['Data','Powierzchnia','Urządzenie','Kreacja','Kategoria','Lokalizacja','Wyświetlenia','Kliknięcia'] as $label)<th scope="col">{{ $label }}</th>@endforeach</tr></thead>
                    <tbody>@forelse($rows as $day)<tr><td>{{ $day->day }}</td><td>{{ $placements[$day->placement_id] ?? $day->placement_id }}</td><td>{{ $day->device }}</td>
                        <td>{{ $day->creative_id }}</td><td>{{ $day->category_id ?: '—' }}</td><td>{{ $day->location_id ?: '—' }}</td><td>{{ $day->units }}</td><td>{{ $day->clicks }}</td></tr>
                    @empty<tr><td colspan="8">Brak zdarzeń w wybranym okresie.</td></tr>@endforelse</tbody>
                </table>
            </div>
            {{ $rows->links('components.ui.pagination') }}
        </section>
    </div>
</x-dynamic-component>
