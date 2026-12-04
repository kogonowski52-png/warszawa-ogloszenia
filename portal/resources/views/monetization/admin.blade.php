<x-layouts.admin title="Monetyzacja">
    @php
        $tabs = ['raporty'=>'Raporty','promocje'=>'Promocje','uprawnienia'=>'Uprawnienia','ustawienia'=>'Ustawienia','agregaty'=>'Agregaty'];
    @endphp
    <nav class="mon-tabs" aria-label="Administracja monetyzacją">
        @foreach($tabs as $name=>$label)
            @can('monetization.'.\App\Modules\Monetization\MonetizationAdmin::TABS[$name])
                <a href="{{ route('admin.monetization.index',[$name]) }}" @if($tab === $name) aria-current="page" @endif>{{ $label }}</a>
            @endcan
        @endforeach
        @can('finance.products')<a href="{{ route('admin.finance.section','produkty') }}">Katalog produktów</a>@endcan
        @can('listings.rules')<a href="{{ route('admin.listings.policy') }}">Polityka publikacji</a>@endcan
    </nav>
    @if($tab === 'raporty')
        <form class="panel finance-form mon-controls" method="get" action="{{ route('admin.monetization.index','raporty') }}">
            <label>Tryb<select name="mode">@foreach(\App\Modules\Monetization\FinancialRollups::MODES as $value)<option value="{{ $value }}" @selected($mode === $value)>{{ $value }}</option>@endforeach</select></label>
            <label>Miesiąc<input type="month" name="month" value="{{ $month }}" required></label>
            <x-ui.button type="submit" secondary>Pokaż raport</x-ui.button>
        </form>
        <section class="section"><h2>Abonamenty</h2>
            <div class="finance-grid">
                @foreach(['mrr'=>'MRR brutto','arr'=>'ARR brutto','churn'=>'Odpływ na koniec okresu','renewed'=>'Firmy z ciągłym odnowieniem','pending'=>'Oczekujące zamówienia','failed'=>'Nieudane płatności lub wygaśnięcia'] as $key=>$label)
                <article class="panel finance-card"><h3>{{ $label }}</h3><p class="finance-price">
                    {{ in_array($key,['mrr','arr']) ? \App\Modules\Finance\Finance::zl($data[$key]) : ($key === 'churn' ? ($data[$key] === null ? '—' : number_format($data[$key],2,',',' ').'%') : $data[$key]) }}
                </p></article>
                @endforeach
            </div>
            <p class="meta">MRR normalizuje wartość aktywnych, opłaconych okresów. ARR to MRR × 12. Świadczenia z zestawów nie mają przypisanej ceny abonamentu.</p>
            <dl class="mon-facts panel finance-form">
                @foreach(['opened'=>'Firmy na początku','new'=>'Rozpoczęte okresy (firmy)','lost'=>'Brak aktywnego okresu na koniec','prefs'=>'Rezygnacje z przypomnienia','trials'=>'Rozpoczęte próby','converted'=>'Próby zakończone zakupem'] as $key=>$label)
                    <div><dt>{{ $label }}</dt><dd>{{ $data[$key] }}</dd></div>
                @endforeach
            </dl>
            @foreach($data['current'] as $tier)<p>{{ ucfirst($tier->tier) }} · {{ $tier->companies }} firm</p>@endforeach
        </section>
        <section class="panel finance-form"><h2>Rozliczenia</h2>
            @include('monetization.freshness',['summary'=>$data['finance']])
            <dl class="mon-facts">
                <div><dt>Sprzedaż brutto</dt><dd>{{ \App\Modules\Finance\Finance::zl($data['finance']['sales']->gross) }}</dd></div>
                <div><dt>Potwierdzone zwroty</dt><dd>{{ \App\Modules\Finance\Finance::zl($data['finance']['refunds']) }}</dd></div>
                <div><dt>Rozliczenia operatora netto</dt><dd>{{ \App\Modules\Finance\Finance::zl($data['finance']['settlements']->net) }}</dd></div>
            </dl>
            @if(in_array($data['finance']['basis'],['daily','daily_rebuild'],true))
                @foreach(['subscription'=>'Abonamenty','bundle'=>'Zestawy','listing_promo'=>'Promocje ogłoszeń','company_promo'=>'Promocje firm','listing_package'=>'Pakiety'] as $key=>$label)
                    @if(isset($data['products'][$key]))<p>{{ $label }} · {{ $data['products'][$key]->quantity }} szt. · {{ \App\Modules\Finance\Finance::zl($data['products'][$key]->gross) }}</p>@endif
                @endforeach
            @endif
        </section>
    @elseif($tab === 'promocje')
        <section class="section"><h2>Promocje w portalu</h2>
            @forelse($data as $row)
                <article class="panel finance-form mon-admin-row">
                    <div><h3>{{ $row->title ?? $row->name }}</h3><p>{{ \App\Modules\Monetization\Promotions::LABELS[$row->variant] }} · {{ \App\Modules\Monetization\Promotions::STATES[$row->state] }}</p></div>
                    @if(in_array($row->state,['pending_review','scheduled','running','paused','review'],true))
                        <form class="account-form" method="post" action="{{ route('admin.monetization.mutate','promotion') }}">@csrf
                            <input type="hidden" name="id" value="{{ $row->id }}">
                            <label>Operacja<select name="operation">@if(in_array($row->state,['paused','review'],true))<option value="resume">Wznów</option>@else<option value="pause">Wstrzymaj</option>@endif<option value="cancel">Zakończ lub rozlicz</option></select></label>
                            <label>Powód<input name="reason" maxlength="400" required></label>
                            <x-ui.button type="submit" secondary>Zapisz zmianę</x-ui.button>
                        </form>
                    @endif
                </article>
            @empty<p class="panel finance-form">Brak promocji w rejestrze.</p>@endforelse
            <x-ui.pagination :paginator="$data" />
        </section>
    @elseif($tab === 'uprawnienia')
        <section class="panel finance-form"><h2>Przyznaj czasowe uprawnienie</h2>
            <form class="account-form" method="post" action="{{ route('admin.monetization.mutate','grant') }}">@csrf
                <div class="mon-controls">
                    <label>Identyfikator konta<input name="user" maxlength="26" required></label>
                    <label>Liczba jednostek<input type="number" name="units" min="1" max="250" value="1" required></label>
                    <label>Dni ważności<input type="number" name="days" min="1" max="365" value="7" required></label>
                    <label>Identyfikator kategorii<input type="number" name="category_id" min="1"></label>
                </div>
                <div class="mon-controls">
                    <label>Identyfikator ogłoszenia dla promocji<input name="listing" maxlength="26"></label>
                    <label>Typ promocji<select name="variant">@foreach(\App\Modules\Monetization\Catalogue::LISTING_PROMOTIONS as $key=>$surfaces)<option value="{{ $key }}">{{ \App\Modules\Monetization\Promotions::LABELS[$key] }}</option>@endforeach</select></label>
                </div>
                <label>Powód<input name="reason" maxlength="400" required></label>
                <x-ui.button type="submit">Przyznaj uprawnienie</x-ui.button>
            </form>
        </section>
        <section class="section"><h2>Rejestr pakietów</h2>
            @forelse($data as $row)
                <article class="panel finance-form mon-admin-row"><p>#{{ $row->id }} · Konto {{ $row->authority_id }} · {{ $row->remaining }}/{{ $row->total }} · do {{ \App\Modules\Finance\Reports::localDate($row->expires_at) }}</p>
                    @if(!$row->revoked_at && !$row->finance_item_id)
                        <form class="account-form" method="post" action="{{ route('admin.monetization.mutate','revoke') }}">@csrf
                            <input type="hidden" name="id" value="{{ $row->id }}"><label>Powód odebrania<input name="reason" maxlength="400" required></label>
                            <x-ui.button type="submit" secondary>Cofnij uprawnienie</x-ui.button>
                        </form>
                    @endif
                </article>
            @empty<p class="meta">Brak przyznanych pakietów.</p>@endforelse
            <x-ui.pagination :paginator="$data" />
        </section>
    @elseif($tab === 'agregaty')
        <section class="panel finance-form"><h2>Agregaty finansowe</h2><p class="meta">Odbudowa przetwarza kolejne doby przez CRON. Raport pokazuje odczyt źródłowy, gdy agregat nie jest gotowy.</p>
            @forelse($data as $row)<p>{{ $row->mode }} · od {{ $row->first_day }} · kolejna doba {{ $row->next_day }} · aktualizacja {{ $row->updated_at ?? 'oczekuje' }}</p>
            @empty<p class="meta">Agregaty oczekują na pierwsze uruchomienie CRON.</p>@endforelse
            <div class="mon-columns">
                @foreach(['verify'=>'Porównaj z rejestrem','rebuild'=>'Zleć odbudowę'] as $action=>$label)
                    <form class="account-form" method="post" action="{{ route('admin.monetization.mutate',$action) }}">@csrf
                        <label>Tryb<select name="mode">@foreach(\App\Modules\Monetization\FinancialRollups::MODES as $value)<option value="{{ $value }}">{{ $value }}</option>@endforeach</select></label>
                        @if($action === 'verify')<label>Dzień<input type="date" name="day" required></label>@endif
                        <x-ui.button type="submit" secondary>{{ $label }}</x-ui.button>
                    </form>
                @endforeach
            </div>
        </section>
    @else
        <section class="panel finance-form"><h2>Warunki programów i emisji</h2>
            <form class="account-form" method="post" action="{{ route('admin.monetization.mutate','settings') }}">@csrf
                <div class="mon-controls">
                    @foreach(['trial_enabled'=>'Okres próbny','referral_enabled'=>'Program poleceń','analytics'=>'Statystyki promocji'] as $key=>$label)
                        <label>{{ $label }}<select name="{{ $key }}"><option value="0">Wyłączone</option><option value="1" @selected($settings[$key])>Włączone</option></select></label>
                    @endforeach
                    <label>Długość próby<select name="trial_days">@foreach([7,14,30] as $days)<option @selected($settings['trial_days'] === $days)>{{ $days }}</option>@endforeach</select></label>
                </div>
                <div class="mon-controls">
                    <label>Minimalna kwota zakupu w groszach<input type="number" name="referral_min_gross" min="100" value="{{ $settings['referral_min_gross'] }}" required></label>
                    <label>Jednostki nagrody<input type="number" name="referral_units" min="1" max="20" value="{{ $settings['referral_units'] }}" required></label>
                    <label>Dni na rozliczenie polecenia<input type="number" name="referral_wait_days" min="14" max="90" value="{{ $settings['referral_wait_days'] }}" required></label>
                </div>
                <div class="mon-controls">
                    @foreach($settings['slots'] as $key=>$quantity)
                        <label>Karty · {{ ['home'=>'start','search'=>'wyszukiwanie','category'=>'kategoria','location'=>'lokalizacja','directory'=>'katalog','specialty'=>'specjalizacja','company_location'=>'firmy lokalne','company_home'=>'firmy na starcie'][$key] }}
                            <input name="slots[{{ $key }}]" type="number" min="0" max="4" value="{{ $quantity }}" required></label>
                    @endforeach
                </div>
                <x-ui.button type="submit">Zapisz ustawienia</x-ui.button>
            </form>
        </section>
        @foreach($data as $tier)
            @php
                $features = \App\Modules\Finance\Finance::decode($tier->rules);
            @endphp
            <section class="panel finance-form section"><h2>{{ $tier->label }}</h2>
                <form class="account-form" method="post" action="{{ route('admin.monetization.mutate','tier') }}">@csrf
                    <input type="hidden" name="code" value="{{ $tier->code }}">
                    <label>Nazwa planu<input name="label" maxlength="60" value="{{ $tier->label }}" required></label>
                    <div class="mon-controls">
                        @foreach(['portfolio'=>'Realizacje','members'=>'Zespół','services'=>'Usługi','prices'=>'Cennik','branches'=>'Oddziały','gallery'=>'Zdjęcia'] as $key=>$label)
                            <label>{{ $label }}<input type="number" name="features[{{ $key }}]" min="0" max="250" value="{{ $features[$key] }}" required></label>
                        @endforeach
                    </div>
                    <div class="mon-controls">
                        @foreach(['extended'=>'Rozszerzona wizytówka','analytics'=>'Analityka','hide_ads'=>'Ukrycie reklam'] as $key=>$label)
                            <label>{{ $label }}<select name="features[{{ $key }}]"><option value="0">Nie</option><option value="1" @selected($features[$key])>Tak</option></select></label>
                        @endforeach
                    </div>
                    <x-ui.button type="submit" secondary>Zapisz limity planu</x-ui.button>
                </form>
            </section>
        @endforeach
    @endif
    @if($audit->isNotEmpty())
        <section class="section"><h2>Ostatnie operacje</h2>
            <ul class="finance-list">@foreach($audit as $entry)<li>{{ $entry->created_at }} · {{ $entry->action }} {{ $entry->entity_id }}</li>@endforeach</ul>
        </section>
    @endif
</x-layouts.admin>
