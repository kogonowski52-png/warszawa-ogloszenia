<x-layouts.account title="Moje pakiety i promocje">
    <div class="section-head"><div><h1>Moje pakiety i promocje</h1><p class="meta">Sprawdzaj saldo jednostek, okresy emisji i historię.</p></div>
        <x-ui.button :href="route('monetization.prices')">Otwórz cennik</x-ui.button>
    </div>
    <x-ui.form-feedback />
    @php($kinds = ['publication'=>'Publikacje','photos'=>'Dodatkowe zdjęcia','listing_promo'=>'Promocje ogłoszeń','company_promo'=>'Promocje firmy'])
    <section class="section" aria-labelledby="mon-balance">
        <h2 id="mon-balance">Saldo pakietów</h2>
        <div class="finance-grid">
            @forelse($wallet as $row)
                @php($valid = !$row->revoked_at && $row->starts_at <= now()->toDateTimeString() && $row->expires_at > now()->toDateTimeString())
                <article class="panel finance-card">
                    <h3>{{ $kinds[$row->kind] }}</h3><p class="finance-price">{{ $valid ? $row->remaining : 0 }} / {{ $row->total }}</p>
                    <p class="meta">{{ $row->category ?? $row->company ?? 'Konto' }} · {{ $row->revoked_at ? 'Cofnięto' : 'Ważność do '.\Illuminate\Support\Carbon::parse($row->expires_at)->setTimezone('Europe/Warsaw')->format('d.m.Y H:i') }}</p>
                    @if($valid && $row->remaining > 0 && $row->kind !== 'company_promo')<a class="text-link" href="{{ route('listings.mine') }}">Przejdź do ogłoszeń</a>@endif
                </article>
            @empty
                <p class="panel finance-form">Brak zakupionych pakietów.</p>
            @endforelse
        </div>
        <x-ui.pagination :paginator="$wallet" />
    </section>
    <section class="section" aria-labelledby="mon-promotions">
        <h2 id="mon-promotions">Promocje</h2>
        @foreach($orders as $order)
            <p class="panel finance-form">Oczekuje na płatność · <a class="text-link" href="{{ route('finance.order',$order->public_id) }}">{{ $order->number }}</a></p>
        @endforeach
        <p class="meta">Widoczne wyświetlenia i kliknięcia deduplikujemy według sesji, dnia i miejsca emisji. Wskaźniki są szacunkowe.</p>
        <div class="finance-grid">
            @forelse($promos as $promo)
                @php
                    $stats = $metrics->get($promo->id);
                    $state = $promo->state === 'running' && $promo->ends_at <= now()->toDateTimeString() ? 'ended' : $promo->state;
                @endphp
                <article class="panel finance-card">
                    <span class="status-tag">{{ \App\Modules\Monetization\Promotions::STATES[$state] }}</span>
                    <h3>{{ $promo->title ?? $promo->name }}</h3><p>{{ \App\Modules\Monetization\Promotions::LABELS[$promo->variant] }}</p>
                    @if($promo->ends_at)<p class="meta">Do {{ \Illuminate\Support\Carbon::parse($promo->ends_at)->setTimezone('Europe/Warsaw')->format('d.m.Y H:i') }}</p>@endif
                    <dl class="mon-facts"><div><dt>Wyświetlenia</dt><dd>{{ $stats->impressions ?? 0 }}</dd></div>
                        <div><dt>Kliknięcia</dt><dd>{{ $stats->clicks ?? 0 }}</dd></div>
                        <div><dt>CTR</dt><dd>{{ empty($stats->impressions) ? '—' : number_format($stats->clicks * 100 / $stats->impressions,1,',',' ').'%' }}</dd></div>
                        <div><dt>Zapisy po kliknięciu</dt><dd>{{ $stats->favorites ?? 0 }}</dd></div>
                        <div><dt>Kontakty po kliknięciu</dt><dd>{{ $stats->contacts ?? 0 }}</dd></div>
                        <div><dt>Sesje odwiedzające w dniach emisji</dt><dd>{{ $stats->visitors ?? 0 }}</dd></div>
                        <div><dt>Odczyty strony po kliknięciu</dt><dd>{{ $stats->views ?? 0 }}</dd></div>
                        <div><dt>Rozpoczęte rozmowy</dt><dd>{{ $stats->threads ?? 0 }}</dd></div>
                        <div><dt>Emisje w 7 dniach</dt><dd>{{ $stats->impressions_week ?? 0 }}</dd></div>
                        <div><dt>Emisje w poprzednich 7 dniach</dt><dd>{{ $stats->impressions_previous ?? 0 }}</dd></div>
                        @if($promo->promo_cost !== null)<div><dt>Koszt brutto</dt><dd>{{ \App\Modules\Finance\Finance::zl($promo->promo_cost) }}</dd></div>@endif
                    </dl>
                </article>
            @empty
                <p class="panel finance-form">Brak historii promocji.</p>
            @endforelse
        </div>
        <x-ui.pagination :paginator="$promos" />
    </section>
    <section class="section"><h2>Historia użycia jednostek</h2>
        @forelse($uses as $use)<p>{{ $kinds[$use->kind] }} · {{ $use->title ?? $use->name }} · {{ \App\Modules\Finance\Reports::localDate($use->created_at) }}</p>
        @empty<p class="meta">Jednostki jeszcze nie zostały wykorzystane.</p>@endforelse
        <x-ui.pagination :paginator="$uses" />
    </section>
    @if($referrals)
        <section class="panel finance-form"><h2>Program poleceń</h2><p class="meta">Nagroda jest jednostką publikacji. Przysługuje po rozliczeniu kwalifikującego się zakupu.</p>
            @if($code)<p>Twój kod <strong>{{ $code }}</strong> · Przyznane nagrody {{ $results }}</p>
            @else
                <form class="account-form" method="post" action="{{ route('monetization.referral') }}">@csrf
                    <label><input type="checkbox" name="consent" value="1" required> Chcę wygenerować kod polecenia</label><x-ui.button type="submit" secondary>Wygeneruj kod</x-ui.button>
                </form>
            @endif
            <form class="account-form section" method="post" action="{{ route('monetization.referral') }}">@csrf
                <label for="referral-code">Otrzymany kod</label><input id="referral-code" name="code" maxlength="26" required>
                <label><input type="checkbox" name="consent" value="1" required> Zgadzam się na użycie kodu do rozliczenia polecenia</label>
                <x-ui.button type="submit" secondary>Zapisz kod</x-ui.button>
            </form>
        </section>
    @endif
</x-layouts.account>
