<x-layouts.account title="Moje zlecenia" focus-mode>
    <div class="jobs-flow">
        <header class="jobs-section-head"><p class="meta">Zlecenia, oferty wykonawców i wybrane firmy</p><x-ui.button :href="route('jobs.start')">Dodaj zlecenie</x-ui.button></header>
        <div class="jobs-actions">
            <form class="jobs-sort" method="get" action="{{ route('jobs.mine') }}"><label class="jobs-field"><span class="sr-only">Status zlecenia</span><select name="state"><option value="">Wszystkie statusy</option>
                @foreach(\App\Modules\ServiceRequests\RequestData::STATES as $value=>$label)<option value="{{ $value }}" @selected($state===$value)>{{ $label }}</option>@endforeach</select></label><x-ui.button secondary type="submit">Filtruj</x-ui.button></form>
            <a class="text-link" href="{{ route('messages.index') }}">Wiadomości</a><a class="text-link" href="{{ route('companies.favorites') }}">Zapisane firmy</a><a class="text-link" href="{{ route('companies.myCases') }}">Opinie i sprawy</a>
        </div>
        <div class="panel jobs-content">
            @forelse($jobs as $job)
                <article class="jobs-row"><div><span class="jobs-badge">{{ \App\Modules\ServiceRequests\RequestData::STATES[$job->state] }}</span>
                <h2><a href="{{ route('jobs.customer',$job->public_id) }}">{{ $job->title ?? \App\Modules\ServiceRequests\RequestData::decode($job->draft_data)['title'] ?? 'Nowe zlecenie' }}</a></h2>
                <p class="meta">{{ $job->offer_count }} ofert @if($job->published_at) · od {{ substr($job->published_at,0,10) }} do {{ substr($job->closes_at,0,10) }}@endif</p></div>
                <div class="jobs-actions">
                    @if($job->state==='draft')<x-ui.button secondary :href="route('jobs.editor',[$job->public_id,1])">Edytuj szkic</x-ui.button>@endif
                    <a class="text-link" href="{{ route('jobs.customer',$job->public_id) }}">Zobacz zlecenie</a>
                </div></article>
            @empty
                <div class="jobs-empty"><h2>Brak zleceń w tym widoku</h2><p>Po dodaniu zlecenia znajdziesz tutaj jego status i otrzymane oferty.</p></div>
            @endforelse
            <x-ui.pagination :paginator="$jobs" />
        </div>
        @if($saved->isNotEmpty())<section><h2>Zapisane zlecenia</h2><div class="jobs-grid">@foreach($saved as $item)@include('jobs.card')@endforeach</div></section>@endif
        @if($cases->isNotEmpty())<section class="panel jobs-content"><h2>Moje zgłoszenia i odwołania</h2><ul class="jobs-history">
            @foreach($cases as $case)<li><strong>{{ \App\Modules\ServiceRequests\RequestCases::KINDS[$case->kind] }}</strong> · {{ $case->title }}<p class="meta">{{ \App\Modules\ServiceRequests\RequestCases::STATES[$case->state] }} {{ $case->decision }}</p></li>@endforeach
        </ul></section>@endif
    </div>
</x-layouts.account>
