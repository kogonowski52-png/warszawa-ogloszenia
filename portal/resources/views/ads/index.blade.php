<x-layouts.account title="Kampanie reklamowe">
    <div class="ads-account">
        <header class="ads-panel-head"><div><h2>Panel reklamodawcy</h2><p>Terminy, materiały i wyniki Twoich kampanii.</p></div>
            <x-ui.button :href="route('ads.calendar')" secondary>Kalendarz dostępności</x-ui.button>
            <x-ui.button :href="route('cms.commercial.index')" secondary>Artykuły sponsorowane</x-ui.button>
        </header>
        <div class="ads-metrics">
            <div class="panel"><span>Zatwierdzone z rezerwacją lub własne</span><strong>{{ $active }}</strong></div>
            <div class="panel"><span>W moderacji lub do poprawy</span><strong>{{ $pending }}</strong></div>
            <div class="panel"><span>Kwalifikowane wyświetlenia</span><strong>{{ number_format($budget->units, 0, ',', ' ') }}</strong></div>
            <div class="panel"><span>Budżet CPM w kampaniach</span><strong>{{ \App\Modules\Finance\Finance::zl((int) $budget->planned) }}</strong></div>
            <div class="panel"><span>Wykorzystany budżet CPM</span><strong>{{ number_format($budget->spent / 100000, 2, ',', ' ') }} zł</strong></div>
            <div class="panel"><span>Pozostałe jednostki pakietów</span><strong>{{ number_format($budget->remaining_packs, 0, ',', ' ') }}</strong></div>
        </div>
        <nav class="mon-tabs" aria-label="Kampanie reklamowe">
            @foreach([''=>'Wszystkie','active'=>'Aktualne','scheduled'=>'Zaplanowane','pending'=>'Oczekujące','ended'=>'Zakończone'] as $value=>$label)
                <a href="{{ route('ads.index', $value ? ['status'=>$value] : []) }}" @if(($tab ?? '') === $value) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>
        <section class="panel ads-section">
            <h2>Moje kampanie</h2>
            @forelse($campaigns as $campaign)
                <article class="ads-list-row">
                    <div><h3><a href="{{ route('ads.details',$campaign->public_id) }}">{{ $campaign->name }}</a></h3>
                        <p>{{ \App\Modules\Advertising\Ads::MODELS[$campaign->model] }} · {{ \App\Modules\Advertising\Ads::warsaw($campaign->ends_at) }}</p></div>
                    <span class="ad-label">{{ \App\Modules\Advertising\Ads::STATES[$campaign->state] }}</span>
                    <a class="text-link" href="{{ route('ads.wizard',[$campaign->public_id,$campaign->wizard_step]) }}">Otwórz kreator</a>
                </article>
            @empty<p>Utwórz profil reklamodawcy i zacznij od szkicu kampanii.</p>@endforelse
            {{ $campaigns->links('components.ui.pagination') }}
        </section>
        <div class="ads-grid">
            <section class="panel ads-section">
                <h2>Nowa kampania</h2>
                @if($advertisers->isNotEmpty())
                    <form method="post" action="{{ route('ads.create') }}" class="account-form">@csrf
                        <label>Reklamodawca<select name="advertiser" required>@foreach($advertisers as $item)<option value="{{ $item->id }}">{{ $item->public_name }}</option>@endforeach</select></label>
                        <label>Nazwa kampanii<input name="name" maxlength="120" required></label>
                        <x-ui.button type="submit">Utwórz szkic</x-ui.button>
                    </form>
                @else<p>Dodaj profil reklamodawcy, aby utworzyć szkic.</p>@endif
            </section>
            <section class="panel ads-section">
                <h2>Dane reklamodawcy</h2>
                <form method="post" action="{{ route('ads.enroll') }}" class="account-form">@csrf
                    <label>Właściciel kampanii<select name="company"><option value="">Moje konto</option>@foreach($sites as $site)<option value="{{ $site->public_id }}">{{ $site->name }}</option>@endforeach</select></label>
                    <label>Publiczna nazwa reklamodawcy<input name="public_name" maxlength="120" required></label>
                    <label>Publiczna nazwa podmiotu finansującego<input name="payer_name" maxlength="120" required></label>
                    <label class="ads-check"><input type="checkbox" name="terms" value="1" required>Akceptuję warunki testowe {{ $settings->terms_version }}. Potwierdzam prawdziwość danych i prawo do użycia materiałów.</label>
                    <x-ui.button type="submit" secondary>Zapisz profil</x-ui.button>
                </form>
            </section>
        </div>
        <section class="panel ads-section"><h2>Biblioteka materiałów</h2>
            @forelse($library as $media)
                <div class="ads-list-row"><strong>{{ $media->title }}</strong><span>{{ $media->format }}</span>
                    @if($media->storage_key)<a class="text-link" href="{{ route('ads.media',$media->public_id) }}">Podgląd pliku</a>@endif
                </div>
            @empty<p>Materiały dodane w kreatorze pojawią się w bibliotece.</p>@endforelse
        </section>
        <div class="wizard-actions"><a class="text-link" href="{{ route('finance.orders') }}">Zamówienia, faktury i zwroty</a>
            <a class="text-link" href="{{ route('business.index') }}">Firmy i uprawnienia zespołu</a></div>
    </div>
</x-layouts.account>
