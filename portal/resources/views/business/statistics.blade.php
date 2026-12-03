<x-layouts.account :title="'Statystyki · '.$site->name" focus-mode>
    @include('business.nav')
    <section class="panel account-panel company-dashboard">
        <div class="section-head"><div><h2>Ruch i kontakt</h2><p class="meta">Ostatnie {{ $report['days'] }} dni · Europe/Warsaw</p></div>
            @if($advanced)<a class="btn secondary" href="{{ route('business.statistics.export',[$site->public_id,'days'=>$report['days']]) }}">Pobierz CSV</a>@endif</div>
        @if($advanced)<nav class="company-business-nav" aria-label="Zakres statystyk">@foreach([7,30,90] as $days)
            <a href="{{ route('business.statistics',[$site->public_id,'days'=>$days]) }}" @if($days===$report['days'])aria-current="page"@endif>{{ $days }} dni</a>
        @endforeach</nav>@endif
        <div class="company-metrics">@foreach(\App\Modules\Companies\CompanyMetrics::LABELS as $key=>$label)
            <div><strong>{{ $report['current'][$key] ?? 0 }}</strong>{{ $label }}
                @if($advanced)<span class="meta">Poprzedni okres · {{ $report['previous'][$key] ?? 0 }}</span>@endif</div>
        @endforeach</div>
        <p class="meta">Dane o ruchu są aktualizowane przez CRON. Kontakty i zapytania oznaczają aktywność w portalu.</p>
    </section>
    @if($advanced && $report['series']!==[])
        <section class="panel account-panel"><h2>Wyświetlenia wizytówki według dni</h2>
            <div class="company-chart">@foreach($report['series'] as $date=>$total)
                <div><time datetime="{{ $date }}">{{ $date }}</time><meter min="0" max="{{ max(1,...array_values($report['series'])) }}" value="{{ $total }}" aria-label="Wyświetlenia {{ $date }}"></meter><span>{{ $total }}</span></div>
            @endforeach</div>
        </section>
    @endif
    <section class="panel account-panel"><h2>Zapytania i reputacja</h2><div class="company-metrics">
        @foreach($report['additional'] as $label=>$value)<div><strong>{{ $value ?? '—' }}</strong>{{ $label }}</div>@endforeach
    </div></section>
</x-layouts.account>
