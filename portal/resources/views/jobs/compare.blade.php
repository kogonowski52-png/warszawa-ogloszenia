@php
    $guestJob = $job->guest_owner_id !== null;
    $jobRoute = $guestJob ? 'guest.job.' : 'jobs.';
@endphp
<x-layouts.account title="Porównaj wykonawców" focus-mode>
    <div class="jobs-flow">
        <header class="jobs-section-head"><div><a class="text-link" href="{{ route($guestJob ? 'guest.job.panel' : 'jobs.customer',$job->public_id) }}">{{ $job->title }}</a><p class="meta">Sprawdź zakres prac, termin i warunki każdej oferty.</p></div></header>
        <form action="{{ route($jobRoute.'compare',$job->public_id) }}" method="get" class="panel jobs-compare-filter jobs-actions">
            <label class="jobs-field">Sortowanie<select name="order">@foreach(['newest'=>'Najnowsze','price'=>'Cena podana w ofercie','term'=>'Termin rozpoczęcia','rating'=>'Ocena firmy'] as $value=>$label)<option value="{{ $value }}" @selected(request('order','newest')===$value)>{{ $label }}</option>@endforeach</select></label>
            <label class="jobs-check"><input name="shortlist" type="checkbox" value="1" @checked(request()->boolean('shortlist'))> Tylko oznaczone</label>
            <x-ui.button type="submit" secondary>Pokaż oferty</x-ui.button>
        </form>
        <div class="jobs-compare">
            @forelse($offers as $row)
                @php($data = \App\Modules\ServiceRequests\RequestData::decode($row->snapshot))
                <article class="panel jobs-compare-card">
                    <header><div class="jobs-company-identity">
                        @if($row->logo)<img src="{{ route('companies.image',[$row->company_public_id,$row->logo,'miniatura']) }}" alt="" width="44" height="44" loading="lazy">
                        @else<span class="company-monogram" aria-hidden="true">{{ mb_substr($row->company_name,0,1) }}</span>@endif
                        <div><h2>{{ $row->company_name }}</h2><a class="text-link" href="{{ route('companies.show',$row->company_slug.'-'.$row->company_public_id) }}">Wizytówka firmy</a></div>
                    </div>
                    <p class="meta"><x-ui.icon name="star" :size="16" /> {{ $row->rating_count ? number_format((float)$row->rating_rank,1,',','').' · '.$row->rating_count.' opinii' : 'Brak opinii' }}
                        @if($row->verified_until > now()->toDateTimeString()) <span class="jobs-badge">Zweryfikowana</span>@endif
                    </p></header>
                    <div class="jobs-compare-price"><span>{{ \App\Modules\ServiceRequests\RequestOffers::STATES[$row->state] }} · Wersja {{ $row->version }}</span>
                        <strong>{{ \App\Modules\ServiceRequests\RequestData::price($data['price_mode'],$data['amount_grosze'],$data['maximum_grosze']) }}</strong>
                        <span>{{ \App\Modules\ServiceRequests\RequestData::PRICES[$data['price_mode']] }} {{ $data['rate']==='gross' ? '· brutto' : '· netto' }}</span>
                    </div>
                    <dl class="jobs-compare-facts">
                        <div><dt>Zakres prac</dt><dd>{{ $data['scope'] }}</dd></div>
                        <div><dt>Najbliższy termin</dt><dd>{{ $data['start_on'] ?? 'Do ustalenia' }} @if(!empty($data['duration'])) · {{ $data['duration'] }}@endif</dd></div>
                        <div><dt>Kosztorys</dt><dd>{{ count($data['items'] ?? []) }} pozycji @if(!empty($data['items'])) · <a class="text-link" href="{{ route($jobRoute.'offer.print',[$job->public_id,$row->public_id]) }}">Otwórz kosztorys</a>@endif</dd></div>
                        <div><dt>Gwarancja</dt><dd>{{ $data['warranty'] ?? 'Do uzgodnienia' }}</dd></div>
                        <div><dt>Ważna do</dt><dd>{{ $data['valid_until'] }}</dd></div>
                        <div><dt>Usługi i realizacje</dt><dd>{{ collect($data['entries'] ?? [])->pluck('title')->implode(' · ') ?: 'Brak powiązanych pozycji' }}</dd></div>
                    </dl>
                    <div class="jobs-actions"><x-ui.button :href="route($jobRoute.'offer.show',[$job->public_id,$row->public_id])">Szczegóły oferty</x-ui.button>
                    @if($row->thread)<a class="text-link" href="{{ route('messages.show',$row->thread) }}">Rozmowa</a>@endif</div>
                    <details @if($row->shortlisted) open @endif><summary>Krótka lista i notatka</summary>
                        <form class="jobs-form" method="post" action="{{ route($jobRoute.'offer.note',[$job->public_id,$row->public_id]) }}">@csrf
                            <input type="hidden" name="shortlisted" value="0"><label class="jobs-check"><input name="shortlisted" type="checkbox" value="1" @checked($row->shortlisted)> Dodaj do krótkiej listy</label>
                            <label class="jobs-field">Prywatna notatka<textarea name="note" maxlength="700" rows="2">{{ $row->note }}</textarea></label><x-ui.button type="submit" secondary>Zapisz</x-ui.button>
                        </form>
                    </details>
                </article>
            @empty
                <div class="panel jobs-empty"><h2>Brak ofert w tym widoku</h2><p>Oferty pojawią się po ich przesłaniu przez firmy.</p></div>
            @endforelse
        </div>
        <x-ui.pagination :paginator="$offers" />
    </div>
</x-layouts.account>
