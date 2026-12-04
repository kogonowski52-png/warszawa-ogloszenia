<x-layouts.admin :title="$title">
    @include('finance.admin.nav')
    @if(in_array($section, ['zamowienia','platnosci','dokumenty','zwroty','reklamacje','ksef','uzgadnianie','raporty','audyt'], true))
        <section class="panel finance-form finance-section">
            @include('finance.admin.filter')
            @can('finance.export')
                @php($exports = ['zamowienia'=>'orders','platnosci'=>'payments','dokumenty'=>'documents','zwroty'=>'refunds','uzgadnianie'=>'issues'])
                @if(isset($exports[$section]))<p><a class="text-link" href="{{ route('admin.finance.csv', ['section'=>$exports[$section], 'mode'=>$mode, 'month'=>$month]) }}">Pobierz CSV za miesiąc</a></p>@endif
            @endcan
        </section>
    @endif
    @if($section === 'raporty')
        @include('monetization.freshness', ['summary'=>$data])
        @include('finance.admin.summary', ['summary' => $data])
        <p><a class="text-link" href="{{ route('admin.finance.csv', ['section'=>'settlements','mode'=>$mode,'month'=>$month]) }}">Zestawienie operatora CSV</a></p>
    @elseif($section === 'operatorzy')
        @include('finance.admin.settings')
    @else
        <section class="panel finance-form finance-section">
            <h2>{{ ['podatki'=>'Wersje danych sprzedawcy','ksef'=>'Wysyłka i statusy','uzgadnianie'=>'Niezgodności'][$section] ?? $title }}</h2>
            <ul class="finance-list">
                @forelse($data as $row)
                    <li>@include('finance.admin.row')</li>
                @empty<li>Brak zapisów dla wybranego zbioru.</li>@endforelse
            </ul>
            {{ $data->withQueryString()->links() }}
        </section>
        @if(in_array($section, ['ceny','kupony','podatki','uzgadnianie'], true))
            @include('finance.admin.forms')
        @endif
    @endif
</x-layouts.admin>
