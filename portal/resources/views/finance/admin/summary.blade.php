@php($money = \App\Modules\Finance\Finance::class)
<section class="finance-metrics" aria-label="Zestawienie miesięczne">
    <div><strong>{{ $money::zl((int) $summary['sales']->gross) }}</strong>Sprzedaż brutto</div>
    <div><strong>{{ $money::zl((int) $summary['sales']->net) }}</strong>Sprzedaż netto</div>
    <div><strong>{{ $money::zl((int) $summary['sales']->tax) }}</strong>VAT na sprzedaży</div>
    <div><strong>{{ $summary['orders'] }}</strong>Nowe zamówienia</div>
    <div><strong>{{ $summary['sales']->paid }}</strong>Rozliczone zamówienia</div>
    <div><strong>{{ $summary['failed'] }}</strong>Zamknięte bez wpłaty</div>
    <div><strong>{{ $money::zl((int) $summary['refunds']) }}</strong>Potwierdzone zwroty</div>
    <div><strong>{{ $money::zl($summary['average']) }}</strong>Średnie zamówienie</div>
    <div><strong>{{ $summary['settlements']->entries ? $money::zl((int) $summary['settlements']->fees) : 'Brak danych' }}</strong>Prowizje z raportów</div>
    <div><strong>{{ $summary['settlements']->entries ? $money::zl((int) $summary['settlements']->net) : 'Brak danych' }}</strong>Rozliczone u operatora</div>
</section>
<div class="finance-layout">
    <section class="panel finance-form"><h2>Sprzedaż według produktów</h2>
        <div class="finance-scroll"><table class="finance-table"><thead><tr><th>SKU</th><th>Sztuki</th><th class="right">Brutto</th></tr></thead><tbody>
            @forelse($summary['products'] as $row)<tr><td>{{ $row->sku }}</td><td>{{ $row->quantity }}</td><td class="right">{{ $money::zl((int) $row->total) }}</td></tr>
            @empty<tr><td colspan="3">Brak opłaconych produktów w okresie.</td></tr>@endforelse
        </tbody></table></div>
    </section>
    <section class="panel finance-form"><h2>Podatek według stawek</h2>
        <p class="meta">Zestawienie zapisanej sprzedaży dla księgowości.</p>
        <div class="finance-scroll"><table class="finance-table"><thead><tr><th>Stawka</th><th>Netto</th><th>Podatek</th></tr></thead><tbody>
            @forelse($summary['vat'] as $row)<tr><td>{{ $row->tax_code }}</td><td>{{ $money::zl((int) $row->net) }}</td><td>{{ $money::zl((int) $row->tax) }}</td></tr>
            @empty<tr><td colspan="3">Brak danych w okresie.</td></tr>@endforelse
        </tbody></table></div>
    </section>
</div>
