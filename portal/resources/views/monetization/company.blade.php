<x-layouts.account title="Abonament i widoczność firmy" focus-mode>
    <div class="section-head">
        <h2>{{ $site->name }}</h2>
        <div class="finance-actions">
            <x-ui.button :href="route('business.dashboard',$site->public_id)" secondary>Panel firmy</x-ui.button>
            <x-ui.button :href="route('finance.company',$site->public_id)" secondary>Rozliczenia</x-ui.button>
        </div>
    </div>
    <div class="mon-columns">
        <section class="panel finance-card"><h2>{{ $plan['label'] }}</h2>
            <p class="meta">Odnowienie ręczne. Automatyczne obciążenia są wyłączone.</p>
            @if($preferences?->cancelled_at)<p>Przypomnienia o zakupie kolejnego okresu są wyłączone.</p>@endif
            @if($canPurchase)
                <div class="finance-actions">
                    @if($preferences?->renewal_sku)
                        <x-ui.button :href="route('monetization.prices',['sekcja'=>'abonamenty','produkt'=>$preferences->renewal_sku,'cel'=>$site->public_id])">Odnów ręcznie</x-ui.button>
                    @endif
                    <x-ui.button :href="route('monetization.prices',['sekcja'=>'abonamenty','cel'=>$site->public_id])" secondary>Porównaj plany</x-ui.button>
                </div>
            @endif
            @if($owner && $preferences?->renewal_sku && !$preferences->cancelled_at)
                <form method="post" action="{{ route('monetization.cancel',$site->public_id) }}">@csrf
                    <x-ui.button type="submit" secondary>Wyłącz przypomnienia o odnowieniu</x-ui.button>
                </form>
            @endif
            @if($trial)
                <form class="account-form" method="post" action="{{ route('monetization.trial',$site->public_id) }}">@csrf
                    <label><input type="checkbox" name="consent" value="1" required> Akceptuję warunki bezpłatnego okresu Premium</label>
                    <x-ui.button type="submit" secondary>Aktywuj okres próbny</x-ui.button>
                </form>
            @endif
        </section>
        <section class="panel finance-card"><h2>Wykorzystanie</h2>
            <dl class="mon-facts">
                @foreach(['service'=>['Usługi','services'],'project'=>['Realizacje','portfolio'],'team'=>['Zespół','members']] as $type=>[$label,$key])
                    <div><dt>{{ $label }}</dt><dd>{{ $usage[$type] ?? 0 }} / {{ $plan['rules'][$key] }}</dd></div>
                @endforeach
                <div><dt>Aktywne ogłoszenia przypisane do firmy</dt><dd>{{ $usage['listings'] }}</dd></div>
                <div><dt>Kredyty odpowiedzi</dt><dd>{{ $credits['answer'] ?? 0 }}</dd></div>
                <div><dt>Kredyty kontaktów</dt><dd>{{ $credits['contact'] ?? 0 }}</dd></div>
            </dl>
            @if($canPurchase && $site->state === 'published')
                <a class="text-link" href="{{ route('monetization.prices',['sekcja'=>'firmy','cel'=>$site->public_id]) }}">Wybierz promocję firmy</a>
                @if($promoCredits)
                    <form method="post" action="{{ route('monetization.credit.company',$site->public_id) }}">@csrf
                        <x-ui.button type="submit" secondary>Użyj promocji z pakietu</x-ui.button>
                    </form>
                @endif
            @endif
        </section>
    </div>
    <section class="section"><h2>Opłacone i przyznane okresy</h2>
        @forelse($terms as $term)
            <div class="panel finance-form mon-term">
                <strong>{{ ucfirst($term->tier) }}</strong>
                <time>{{ \App\Modules\Finance\Reports::localDate($term->starts_at) }} – {{ \App\Modules\Finance\Reports::localDate($term->ends_at) }}</time>
                <span class="status-tag">{{ $term->revoked_at ? 'Cofnięty' : ($term->ends_at <= now()->toDateTimeString() ? 'Zakończony' : ($term->starts_at > now()->toDateTimeString() ? 'Zaplanowany' : 'Aktywny')) }}</span>
                @if($term->origin === 'trial')<span class="meta">Okres próbny</span>@endif
            </div>
        @empty<p class="meta">Firma korzysta z dostępu podstawowego.</p>@endforelse
        <x-ui.pagination :paginator="$terms" />
    </section>
</x-layouts.account>
