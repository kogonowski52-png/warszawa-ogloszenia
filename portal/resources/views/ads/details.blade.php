@php
    use App\Modules\Advertising\Ads;
    use App\Modules\Finance\Finance;
@endphp
<x-layouts.account :title="$campaign->name">
    <div class="ads-account">
        <header class="ads-panel-head"><div><span class="ad-label">{{ Ads::STATES[$campaign->state] }}</span><h2>Szczegóły kampanii</h2></div>
            <div class="wizard-actions"><x-ui.button :href="route('ads.report',$campaign->public_id)">Statystyki</x-ui.button><x-ui.button :href="route('ads.wizard',[$campaign->public_id,$campaign->wizard_step])" secondary>Otwórz kreator</x-ui.button></div>
        </header>
        <div class="ads-metrics">
            <div class="panel"><span>Kwalifikowane wyświetlenia po korektach</span><strong>{{ number_format($campaign->used_units,0,',',' ') }}</strong></div>
            <div class="panel"><span>Wykorzystany budżet CPM</span><strong>{{ number_format($campaign->spent_milli_grosze / 100000,2,',',' ') }} zł</strong></div>
            <div class="panel"><span>Pozostałe jednostki lub budżet</span><strong>{{ $campaign->units ? max(0,$campaign->units-$campaign->used_units) : ($campaign->budget_grosze ? number_format(max(0,$campaign->budget_grosze*1000-$campaign->spent_milli_grosze)/100000,2,',',' ').' zł' : '—') }}</strong></div>
        </div>
        <section class="panel ads-section">
            <h2>Emisja i zamówienie</h2>
            <dl class="mon-facts"><div><dt>Model</dt><dd>{{ Ads::MODELS[$campaign->model] }}</dd></div>
                <div><dt>Termin</dt><dd>{{ Ads::warsaw($campaign->starts_at) }} – {{ Ads::warsaw($campaign->ends_at) }}</dd></div>
                <div><dt>Status rezerwacji</dt><dd>{{ $booking?->state ?? 'Brak rezerwacji' }}</dd></div>
                @if($booking?->order_public_id)<div><dt>Zakup</dt><dd><a href="{{ route('finance.order',$booking->order_public_id) }}">Dokumenty i rozliczenia</a></dd></div>@endif
            </dl>
            <div class="wizard-actions">
                @foreach(['copy'=>'Kopiuj lub zamów kolejny okres','pause'=>'Wstrzymaj','resume'=>'Wznów','end'=>'Zakończ'] as $action=>$label)
                    @continue($action==='pause' && $campaign->state!=='approved' || $action==='resume' && $campaign->state!=='paused' || $action==='end' && in_array($campaign->state,['ended','blocked'],true))
                    <form method="post" action="{{ route('ads.act',$campaign->public_id) }}">@csrf<input name="operation" type="hidden" value="{{ $action }}"><x-ui.button type="submit" secondary>{{ $label }}</x-ui.button></form>
                @endforeach
            </div>
            @if($proposal && $proposal->accepted_at === null)
                <form method="post" action="{{ route('ads.act',$campaign->public_id) }}" class="account-form">@csrf
                    <p>Proponowany termin od {{ Ads::warsaw($proposal->starts_at) }} do {{ Ads::warsaw($proposal->ends_at) }}. Akceptacja ponownie sprawdzi dostępność. Cena pozostaje zgodna z zamówieniem.</p>
                    <input type="hidden" name="operation" value="accept-term"><input type="hidden" name="proposal" value="{{ $proposal->id }}">
                    <x-ui.button type="submit">Akceptuję nowy termin</x-ui.button>
                </form>
            @endif
            @if(in_array($campaign->state,['rejected','changes'],true))
                <form method="post" action="{{ route('ads.act',$campaign->public_id) }}" class="account-form">@csrf
                    <input type="hidden" name="operation" value="appeal"><label>Uzasadnienie odwołania<textarea name="reason" maxlength="500" required></textarea></label>
                    <x-ui.button type="submit" secondary>Prześlij do ponownej moderacji</x-ui.button>
                </form>
            @endif
        </section>
        <section class="panel ads-section"><h2>Materiały</h2>@foreach($assets as $asset)
            <div class="ads-list-row"><strong>{{ $asset->title }}</strong><span>{{ $asset->state }} · {{ $asset->format }}</span>
                @if($asset->storage_key)<a href="{{ route('ads.media',$asset->public_id) }}">Podgląd</a>@endif</div>
        @endforeach @if($assets->isEmpty())<p>Brak materiałów.</p>@endif</section>
        <section class="panel ads-section"><h2>Historia zmian</h2>
            @forelse($history as $event)<div class="ads-list-row"><strong>{{ $event->action }}</strong><span>{{ Ads::warsaw($event->created_at) }}</span>
                @if(isset(Finance::decode($event->context)['reason']))<span>{{ Finance::decode($event->context)['reason'] }}</span>@endif</div>
            @empty<p>Historia pojawi się po pierwszej zmianie.</p>@endforelse
        </section>
    </div>
</x-layouts.account>
