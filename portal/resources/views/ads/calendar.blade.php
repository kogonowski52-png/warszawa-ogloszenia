<x-layouts.account title="Kalendarz dostępności reklam" focus-mode>
    <div class="ads-account">
        <form method="get" class="panel ads-section account-form">
            <div class="ads-grid">
                <label>Powierzchnia<select name="placement">@foreach($placements as $row)<option value="{{ $row->id }}" @selected($placement?->id===$row->id)>{{ $row->label }}</option>@endforeach</select></label>
                <label>Miesiąc<input type="month" name="month" value="{{ $month }}" required></label>
                <label>Dni emisji<input type="number" name="days" min="1" max="90" value="{{ $period }}" required></label>
            </div>
            <x-ui.button type="submit">Sprawdź terminy</x-ui.button>
        </form>
        @if($placement)
            <section class="panel ads-section">
                <h2>{{ $placement->label }}</h2>
                <p>Zielone terminy mają wolną pojemność na {{ $period }} dni. Zakup weryfikuje aktualną dostępność przed blokadą miejsca.</p>
                <p class="meta">Formaty {{ implode(', ',\App\Modules\Finance\Finance::decode($placement->formats)) }} · {{ implode(', ',\App\Modules\Finance\Finance::decode($placement->devices)) }}</p>
                @if($offers->isNotEmpty())
                    <details class="ads-details"><summary>Ceny podstawowe dla tego okresu</summary>
                        @foreach($offers as $offer)<p>{{ $offer->name }} · {{ \App\Modules\Finance\Finance::zl($offer->gross) }}
                            @if(\App\Modules\Finance\Finance::decode($offer->delivery)['model'] === 'cpm') budżetu minimalnego @endif</p>@endforeach
                    </details>
                @endif
                <div class="ads-calendar">@foreach($days as $day)
                    <article @class(['ads-day','ads-day-open'=>$day['rotation']])><strong>{{ $day['day'] }}</strong>
                        <span>Rotacja {{ $day['rotation'] ? 'dostępna' : 'zajęta' }}</span><span>Wyłączność {{ $day['exclusive'] ? 'dostępna' : 'zajęta' }}</span>
                    </article>
                @endforeach</div>
            </section>
        @endif
        <a class="text-link" href="{{ route('ads.index') }}">Wróć do kampanii</a>
    </div>
</x-layouts.account>
