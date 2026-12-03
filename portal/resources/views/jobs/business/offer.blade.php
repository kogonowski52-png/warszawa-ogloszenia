@php($title = $editable ? 'Oferta wykonawcy' : 'Zlecenie i warunki oferty')
<x-layouts.account :title="$title" focus-mode>
    <div class="jobs-flow">
        <div class="jobs-section-head"><div><a class="text-link" href="{{ route('jobs.business.index',$site->public_id) }}">{{ $site->name }} · Zlecenia</a><h2>{{ $job->title }}</h2><p class="meta">Status zlecenia · {{ \App\Modules\ServiceRequests\RequestData::STATES[$job->state] }}</p></div>
            @if($offer)<span class="jobs-badge">{{ \App\Modules\ServiceRequests\RequestOffers::STATES[$offer->state] }} @if($offer->version) · Wersja {{ $offer->version }} @endif</span>@endif
        </div>
        <details class="panel jobs-content"><summary>Zakres zlecenia</summary>
            @php($jobBudget = $public['budget'] ?? null)
            @if($jobBudget)<p class="meta">Budżet klienta · {{ \App\Modules\ServiceRequests\RequestData::price($jobBudget['mode'],$jobBudget['low'],$jobBudget['high']) }}</p>@endif
            @include('jobs.snapshot',['data'=>$public])
        </details>
        @if($award)
            <section class="panel jobs-content"><h2>Realizacja zlecenia</h2><p>Klient zaakceptował wersję {{ $award->offer_version }}.</p>
                @if($award->agreed_start)<p>Uzgodniony początek prac {{ $award->agreed_start }}</p>@endif
                @php($url = static fn($action) => route('jobs.business.action',[$site->public_id,$job->public_id,$action]))
                @if(in_array($job->state,['selected','in_progress'],true))
                    <form method="post" action="{{ $url($job->state==='selected'?'acknowledge':'report') }}">@csrf<x-ui.button type="submit">{{ $job->state==='selected' ? 'Potwierdź przyjęcie zlecenia' : 'Zgłoś wykonanie prac' }}</x-ui.button></form>
                @endif
                @include('jobs.lifecycle-forms',['party'=>'company','actionUrl'=>$url,'caseUrl'=>route('jobs.business.case',[$site->public_id,$job->public_id])])
            </section>
        @endif
        @if($offer?->version)
            <div class="jobs-actions">
                @if(in_array('messages',$caps,true) && in_array($offer->state,[...\App\Modules\ServiceRequests\RequestOffers::OPEN,'chosen'],true))
                    <form method="post" action="{{ route('jobs.business.thread',[$site->public_id,$job->public_id]) }}">@csrf<x-ui.button secondary type="submit"><x-ui.icon name="chat" /> Otwórz negocjacje</x-ui.button></form>
                @endif
                @if(in_array('lead_access',$caps,true))<x-ui.button secondary :href="route('jobs.business.contact',[$site->public_id,$job->public_id])">Sprawdź dostęp do kontaktu</x-ui.button>@endif
                @if(in_array($offer->state,\App\Modules\ServiceRequests\RequestOffers::OPEN,true))
                    @foreach(['waiting'=>'Oczekuję na odpowiedź','withdrawn'=>'Wycofaj ofertę'] as $action=>$label)
                        <form method="post" action="{{ route('jobs.business.action',[$site->public_id,$job->public_id,$action]) }}">@csrf<x-ui.button secondary type="submit">{{ $label }}</x-ui.button></form>
                    @endforeach
                @endif
            </div>
        @endif
        @if($published)
            <details class="panel jobs-content" @if(!$editable) open @endif><summary>Opublikowane warunki · wersja {{ $offer->version }}</summary>
                <p class="jobs-prose">{{ $published['scope'] }}</p>
                <p><strong>{{ \App\Modules\ServiceRequests\RequestData::price($published['price_mode'],$published['amount_grosze'],$published['maximum_grosze']) }}</strong> · {{ $published['rate']==='gross' ? 'Brutto' : 'Netto' }}</p>
                @include('jobs.estimate',['data'=>$published])
            </details>
        @endif
        @if($editable)
            @php($value = static fn($key,$default=null) => old($key,$data[$key] ?? $default))
            <form class="jobs-form" method="post" action="{{ route('jobs.business.save',[$site->public_id,$job->public_id]) }}">@csrf
                <input type="hidden" name="version" value="{{ $offer->draft_version ?? 0 }}">
                <section class="panel jobs-content"><h2>Cena i termin</h2>
                    <div class="jobs-field-grid">
                        <label class="jobs-field">Rodzaj ceny<select name="price_mode">@foreach(\App\Modules\ServiceRequests\RequestData::PRICES as $valueKey=>$label)<option value="{{ $valueKey }}" @selected($value('price_mode','fixed')===$valueKey)>{{ $label }}</option>@endforeach</select></label>
                        <label class="jobs-field">Podstawa ceny<select name="rate"><option value="gross" @selected($value('rate','gross')==='gross')>Brutto</option><option value="net" @selected($value('rate')==='net')>Netto</option></select></label>
                        <label class="jobs-field">Cena (zł)<input name="amount" inputmode="decimal" value="{{ old('amount',\App\Modules\Listings\ListingPrice::input($data['amount_grosze'] ?? null)) }}"></label>
                        <label class="jobs-field">Górna cena dla przedziału (zł)<input name="amount_to" inputmode="decimal" value="{{ old('amount_to',($data['price_mode']??'')==='range' ? \App\Modules\Listings\ListingPrice::input($data['maximum_grosze'] ?? null) : '') }}"></label>
                        <label class="jobs-field">Termin rozpoczęcia<input name="start_on" type="date" value="{{ $value('start_on') }}"></label>
                        <label class="jobs-field">Czas realizacji<input name="duration" maxlength="110" value="{{ $value('duration') }}" placeholder="np. trzy dni robocze"></label>
                        <label class="jobs-field">Oferta ważna do<input name="valid_until" type="date" value="{{ $value('valid_until',now()->addDays(7)->toDateString()) }}"></label>
                    </div>
                </section>
                <section class="panel jobs-content"><h2>Zakres i warunki</h2>
                    <label class="jobs-field">Zakres prac<textarea name="scope" rows="4" maxlength="3300" placeholder="Opisz, co obejmuje oferta">{{ $value('scope') }}</textarea></label>
                    <div class="jobs-field-grid">
                        @foreach(['materials'=>['Materiały',1200],'extras'=>['Koszty dodatkowe',1200],'terms'=>['Warunki współpracy',1200],
                            'warranty'=>['Gwarancja',700],'message'=>['Wiadomość dla klienta',1100]] as $key=>[$label,$limit])
                            <label class="jobs-field">{{ $label }}<textarea name="{{ $key }}" rows="2" maxlength="{{ $limit }}">{{ $value($key) }}</textarea></label>
                        @endforeach
                        @if($entries->isNotEmpty())
                            <label class="jobs-field">Powiązane usługi i portfolio<select name="entries[]" multiple size="4">
                                @foreach($entries as $entry)<option value="{{ $entry->public_id }}" @selected(in_array($entry->public_id,old('entries',collect($data['entries'] ?? [])->pluck('public_id')->all()),true))>{{ $entry->title }}</option>@endforeach
                            </select></label>
                        @endif
                    </div>
                </section>
                <details class="panel jobs-content" data-estimate @if(!empty($data['items']) || old('items')) open @endif>
                    <summary>Kosztorys szczegółowy</summary>
                    <p class="meta">Dodaj robociznę, materiały i koszty dodatkowe. Przy cenie stałej kwota będzie zgodna z sumą pozycji.</p>
                    <div data-estimate-rows>@foreach(old('items',$data['items'] ?? [[],[],[]]) as $index=>$item) @include('jobs.business.offer-item') @endforeach</div>
                    <template data-estimate-template>@include('jobs.business.offer-item',['index'=>'__INDEX__','item'=>[]])</template>
                    <button type="button" class="btn secondary" data-estimate-add hidden>Dodaj pozycję</button>
                </details>
                <div class="jobs-actions"><x-ui.button secondary type="submit" name="action" value="draft">Zapisz szkic</x-ui.button>
                    <x-ui.button type="submit" name="action" value="send">{{ $offer?->version ? 'Wyślij nową wersję oferty' : 'Złóż ofertę' }}</x-ui.button></div>
            </form>
        @elseif(!$published)<div class="jobs-empty panel"><h2>Nie można złożyć oferty</h2><p>Sprawdź status zlecenia i wymagania dotyczące weryfikacji firmy.</p></div>@endif
    </div>
</x-layouts.account>
