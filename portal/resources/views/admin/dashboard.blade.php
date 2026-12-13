<x-layouts.admin title="Pulpit">
    <section class="panel admin-dashboard-filter" aria-label="Zakres danych">
        <div>
            <h2>Przegląd portalu</h2>
            <p class="meta">Stan bieżący i aktywność w okresie {{ $period->from->format('d.m.Y') }}–{{ $period->until->subDay()->format('d.m.Y') }}. Odczyt {{ $snapshot['updated'] }}.</p>
            @can('admin.queue')<p class="meta">Ostatni poprawny CRON · {{ $snapshot['lastCron'] ? \Illuminate\Support\Carbon::parse($snapshot['lastCron'], 'UTC')->timezone('Europe/Warsaw')->format('d.m.Y H:i') : 'Brak pomiaru' }}.</p>@endcan
            @if(config('portal.demo'))<p class="meta">Finanse pochodzą z bazy demonstracyjnej.</p>@endif
        </div>
        <form class="admin-period" method="get" action="{{ route('admin.home') }}">
            <label>Okres
                <select name="period">
                    @foreach(\App\Modules\Administration\AdminPeriod::OPTIONS as $key => $label)
                        <option value="{{ $key }}" @selected($period->key === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label>Od<input type="date" name="from" value="{{ $period->from->toDateString() }}"></label>
            <label>Do<input type="date" name="until" value="{{ $period->until->subDay()->toDateString() }}"></label>
            <x-ui.button type="submit" secondary>Wyświetl</x-ui.button>
        </form>
    </section>
    @if($snapshot['metrics'] !== [])
        <dl class="admin-metrics">
            @foreach($snapshot['metrics'] as $metric)
                <div class="panel">
                    <dt><x-ui.icon :name="$metric['icon']" :size="19" /> {{ $metric['label'] }}</dt>
                    <dd>{{ $metric['value'] === null ? '—' : ($metric['money'] ? number_format($metric['value'] / 100, 2, ',', ' ').' zł' : number_format($metric['value'], 0, ',', ' ')) }}</dd>
                    @if($metric['measured'] || $metric['value'] === null)
                        <dd class="admin-comparison">{{ $metric['measured'] ? 'Pomiar '.\Illuminate\Support\Carbon::parse($metric['measured'], 'UTC')->timezone('Europe/Warsaw')->format('d.m H:i') : 'Oczekuje na pomiar CRON' }}</dd>
                    @endif
                    @if($metric['delta'] !== null)
                        <dd class="admin-comparison">
                            {{ $metric['delta'] > 0 ? '+' : '' }}{{ $metric['money'] ? number_format($metric['delta'] / 100, 2, ',', ' ').' zł' : number_format($metric['delta'], 0, ',', ' ') }}
                            względem okresu porównawczego
                        </dd>
                    @endif
                </div>
            @endforeach
        </dl>
    @endif
    <div class="admin-workspace-grid">
        @foreach($snapshot['series'] as $chart)
            <section class="panel admin-chart">
                <h2>{{ $chart['label'] }}</h2>
                @if($chart['values'] === [] || ! array_sum($chart['values']))
                    <p class="meta">Brak pomiarów w tym okresie.</p>
                @else
                    @php($max = max($chart['values']))
                    <ul class="admin-chart-bars" aria-hidden="true">
                        @foreach(array_slice($chart['values'], -10, preserve_keys: true) as $day => $value)
                            <li>
                                <span>{{ preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $day) ? substr($day, 8, 2).'.'.substr($day, 5, 2) : $day }}</span>
                                <progress value="{{ $value }}" max="{{ $max }}"></progress>
                                <b>{{ $chart['money'] ? number_format($value / 100, 2, ',', ' ').' zł' : number_format($value, 0, ',', ' ') }}</b>
                            </li>
                        @endforeach
                    </ul>
                    <details>
                        <summary>Tabela wartości</summary>
                        <table class="data-table">
                            <caption>{{ $chart['label'] }}</caption>
                            <thead><tr><th scope="col">Dzień lub kategoria</th><th scope="col">Wartość</th></tr></thead>
                            <tbody>
                                @foreach($chart['values'] as $day => $value)
                                    <tr><th scope="row">{{ $day }}</th><td>{{ $chart['money'] ? number_format($value / 100, 2, ',', ' ').' zł' : number_format($value, 0, ',', ' ') }}</td></tr>
                                @endforeach
                            </tbody>
                        </table>
                    </details>
                @endif
            </section>
        @endforeach
    </div>
</x-layouts.admin>
