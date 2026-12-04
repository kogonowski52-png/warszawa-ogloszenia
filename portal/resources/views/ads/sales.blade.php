@php
    use App\Modules\Advertising\Ads;
    use App\Modules\Finance\Finance;
@endphp
<x-layouts.admin title="Sprzedaż reklam">
    <div class="ads-account">
        <nav class="mon-tabs" aria-label="Raporty reklam"><a href="{{ route('admin.ads.report') }}">Wyniki emisji</a><a href="{{ route('admin.ads.index','rezerwacje') }}">Rezerwacje</a><a href="{{ route('admin.finance.dashboard') }}">Finanse</a></nav>
        <form method="get" class="panel ads-section account-form">
            <div class="ads-grid">
                <label>Tryb rozliczeń<select name="mode">@foreach(\App\Modules\Monetization\FinancialRollups::MODES as $value)
                    <option value="{{ $value }}" @selected($mode===$value)>{{ $value }}</option>@endforeach</select></label>
                <label>Płatność od<input type="date" name="from" value="{{ $range['from'] }}" required></label>
                <label>Płatność do<input type="date" name="until" value="{{ $range['until'] }}" required></label>
            </div><x-ui.button type="submit">Pokaż sprzedaż</x-ui.button>
        </form>
        <div class="ads-metrics">
            <div class="panel"><span>Opłacone zamówienia</span><strong>{{ $totals->orders }}</strong></div>
            @foreach(['gross'=>'Przyjęte brutto','net'=>'Pierwotna wartość netto','tax'=>'Pierwotny VAT','refunds'=>'Zatwierdzone zwroty zamówień','balance'=>'Brutto po zwrotach'] as $key=>$label)
                <div class="panel"><span>{{ $label }}</span><strong>{{ Finance::zl((int) $totals->{$key}) }}</strong></div>
            @endforeach
        </div>
        <p class="meta">Zestawienie obejmuje zamówienia według daty zarejestrowania płatności i uwzględnia późniejsze zwroty dotyczące tych zamówień. Rozpoznanie przychodu wymaga zasad księgowych. Kampanie własne mają odrębne wyniki emisji.</p>
        <div class="ads-grid">
            @foreach(['Reklamodawcy'=>$byAdvertiser,'Kategorie'=>$byCategory,'Powierzchnie'=>$byPlacement] as $heading=>$values)
                <section class="panel ads-section"><h2>{{ $heading }}</h2>
                    @forelse($values as $row)<div class="ads-list-row"><strong>{{ $row->label }}</strong><span>{{ $row->quantity }} zam. · {{ Finance::zl((int) $row->gross) }}</span></div>
                    @empty<p>Brak opłaconych zamówień w tym zakresie.</p>@endforelse
                </section>
            @endforeach
        </div>
        <section class="panel ads-section"><h2>Nadchodzące terminy i wygasające rezerwacje</h2>
            @forelse($upcoming as $booking)<div class="ads-list-row"><strong>{{ $booking->name }}</strong>
                <span>{{ Ads::warsaw($booking->starts_at) }} – {{ Ads::warsaw($booking->ends_at) }} · {{ $booking->state }}</span>
            </div>@empty<p>Aktualnie brak zajętych terminów.</p>@endforelse
        </section>
    </div>
</x-layouts.admin>
