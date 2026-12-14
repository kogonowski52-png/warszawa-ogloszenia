@php
    $guestJob = $job->guest_owner_id !== null;
    $jobRoute = $guestJob ? 'guest.job.' : 'jobs.';
@endphp
@php($title = $mode==='choose' ? 'Potwierdź wybór wykonawcy' : ($mode==='print' ? 'Kosztorys' : 'Oferta wykonawcy'))
<x-layouts.public :title="$title" noindex body-class="jobs-printable">
    <div class="wrap jobs-page jobs-offer-page">
        <div class="jobs-print-hide"><x-ui.breadcrumb :label="$title" :parents="['Moje zlecenia'=>route($guestJob ? 'guest.index' : 'jobs.mine'),'Porównanie ofert'=>route($jobRoute.'compare',$job->public_id)]" /></div>
        <x-ui.form-feedback />
        <header class="jobs-section-head"><div><h1>{{ $title }}</h1><p class="meta">{{ $job->title }} · {{ $row->company_name }} · Wersja {{ $number }}</p></div>
        @if($mode==='print')<button class="btn secondary jobs-print-hide" type="button" data-job-print>Drukuj</button>@endif</header>
        <div class="jobs-detail">
            <div class="panel jobs-content">
                <div class="jobs-offer-hero"><div><span class="jobs-badge">{{ \App\Modules\ServiceRequests\RequestOffers::STATES[$row->state] }}</span><h2>{{ $row->company_name }}</h2></div>
                    <div><strong>{{ \App\Modules\ServiceRequests\RequestData::price($data['price_mode'],$data['amount_grosze'],$data['maximum_grosze']) }}</strong><p class="meta">{{ \App\Modules\ServiceRequests\RequestData::PRICES[$data['price_mode']] }} · {{ $data['rate']==='gross' ? 'Brutto' : 'Netto' }}</p></div>
                </div>
                @foreach(['scope'=>'Zakres prac','materials'=>'Materiały','extras'=>'Koszty dodatkowe','terms'=>'Warunki współpracy','warranty'=>'Gwarancja','message'=>'Wiadomość wykonawcy'] as $key=>$label)
                    @if(!empty($data[$key]))<section><h2>{{ $label }}</h2><p class="jobs-prose">{{ $data[$key] }}</p></section>@endif
                @endforeach
                @include('jobs.estimate')
                @if($mode==='choose')<section class="jobs-confirm"><h2>Wybierz wersję {{ $number }}</h2><p>Firma otrzyma prośbę o potwierdzenie gotowości. Portal zapisze powyższe warunki bez pobierania zapłaty.</p>
                    <form class="jobs-form" method="post" action="{{ route($jobRoute.'offer.choose',[$job->public_id,$row->public_id]) }}">@csrf
                        <input type="hidden" name="version" value="{{ $number }}"><label class="jobs-check"><input type="checkbox" name="confirmed" value="1" required> Potwierdzam wybór tej wersji oferty</label>
                        <x-ui.button type="submit">Potwierdź wybór</x-ui.button>
                    </form></section>@endif
            </div>
            <aside class="jobs-flow">
                <section class="panel jobs-content jobs-aside"><h2>Termin i ważność</h2><dl class="jobs-facts aside">
                    <div><dt>Rozpoczęcie</dt><dd>{{ $data['start_on'] ?? 'Do uzgodnienia' }}</dd></div>
                    <div><dt>Czas wykonania</dt><dd>{{ $data['duration'] ?? 'Do uzgodnienia' }}</dd></div>
                    <div><dt>Oferta ważna do</dt><dd>{{ $data['valid_until'] }}</dd></div>
                </dl>
                    @if($mode==='show')
                        <div class="jobs-actions jobs-print-hide">
                            @if($number===$row->version && in_array($row->state,\App\Modules\ServiceRequests\RequestOffers::OPEN,true) && in_array($job->state,['active','closed'],true) && !$job->active_award_id && $row->valid_until>now()->toDateTimeString())
                                <x-ui.button :href="route($jobRoute.'offer.preview',[$job->public_id,$row->public_id])">Wybierz wykonawcę</x-ui.button>
                            @endif
                            @if(in_array($row->state,[...\App\Modules\ServiceRequests\RequestOffers::OPEN,'chosen'],true) || $row->thread)
                                <form method="post" action="{{ route($jobRoute.'offer.thread',[$job->public_id,$row->public_id]) }}">@csrf<x-ui.button secondary type="submit"><x-ui.icon name="chat" :size="17" /> Otwórz rozmowę</x-ui.button></form>
                            @endif
                            <x-ui.button secondary :href="route($jobRoute.'offer.print',[$job->public_id,$row->public_id,'revision'=>$number])">Widok do wydruku</x-ui.button>
                        </div>
                    @endif
                </section>
                @if($mode==='show')
                    <section class="panel jobs-content jobs-print-hide"><h2>Wersje oferty</h2><ul class="jobs-history">@foreach($history as $version)
                        <li><a class="text-link" href="{{ route($jobRoute.'offer.show',[$job->public_id,$row->public_id,'revision'=>$version->version]) }}">Wersja {{ $version->version }}</a><time>{{ substr($version->created_at,0,16) }}</time></li>
                    @endforeach</ul>
                    @if(in_array($row->state,\App\Modules\ServiceRequests\RequestOffers::OPEN,true))
                        <details><summary>Odrzuć ofertę</summary><form method="post" action="{{ route($jobRoute.'offer.reject',[$job->public_id,$row->public_id]) }}">@csrf<x-ui.button secondary type="submit">Odrzuć tę ofertę</x-ui.button></form></details>
                    @endif
                    </section>
                @endif
            </aside>
        </div>
    </div>
</x-layouts.public>
