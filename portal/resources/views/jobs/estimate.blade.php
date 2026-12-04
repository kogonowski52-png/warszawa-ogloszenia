@if(!empty($data['items']))
    <section class="jobs-estimate">
        <h2>Kosztorys</h2>
        <div class="jobs-table-wrap" tabindex="0" role="region" aria-label="Pozycje kosztorysu">
            <table class="jobs-table">
                <thead><tr><th scope="col">Pozycja</th><th scope="col">Ilość</th><th scope="col">Cena jednostkowa</th><th scope="col">VAT</th><th scope="col">Wartość</th></tr></thead>
                <tbody>@foreach($data['items'] as $line)
                    <tr><th scope="row">{{ $line['name'] }}<span class="meta block">{{ \App\Modules\ServiceRequests\RequestEstimate::GROUPS[$line['group']] }} @if(!empty($line['description'])) · {{ $line['description'] }}@endif</span></th>
                    <td>{{ $line['quantity'] }} {{ $line['unit'] }}</td><td>{{ \App\Modules\Listings\ListingPrice::format($line['unit_grosze']) }}</td><td>{{ $line['vat'] ?? '—' }}</td>
                    <td>{{ $line['group']==='discount' ? '−' : '' }}{{ \App\Modules\Listings\ListingPrice::format($line['value']) }}</td></tr>
                @endforeach</tbody>
            </table>
        </div>
        <dl class="jobs-cost-total">
            @foreach(\App\Modules\ServiceRequests\RequestEstimate::GROUPS as $key=>$label)
                <div><dt>{{ $label }}</dt><dd>{{ $key==='discount' && $data['totals'][$key]>0 ? '−' : '' }}{{ \App\Modules\Listings\ListingPrice::format($data['totals'][$key]) }}</dd></div>
            @endforeach
            <div><dt>Razem {{ ($data['rate'] ?? 'gross')==='gross' ? 'brutto' : 'netto' }}</dt><dd>{{ \App\Modules\Listings\ListingPrice::format($data['total']) }}</dd></div>
        </dl>
        <p class="meta">Kosztorys ofertowy. Stawki VAT podaje wykonawca.</p>
    </section>
@endif
