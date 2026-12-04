<x-layouts.admin title="Giełda zleceń">
    <div class="jobs-flow">
        @include('jobs.admin.nav')
        @if($jobs !== null)
            <section class="panel jobs-content">
                <div class="jobs-section-head"><h2>{{ ['moderation'=>'Kolejka moderacji','all'=>'Wszystkie zgłoszone zlecenia','active'=>'Aktywne zlecenia','completed'=>'Potwierdzone realizacje'][$tab] }}</h2>
                    <form class="jobs-sort" method="get" action="{{ route('jobs.admin.index') }}"><input type="hidden" name="tab" value="{{ $tab }}"><label class="jobs-field"><span class="sr-only">Identyfikator zlecenia</span><input name="id" value="{{ request('id') }}" maxlength="26" placeholder="Identyfikator zlecenia"></label><x-ui.button secondary type="submit">Znajdź</x-ui.button></form>
                </div>
                @forelse($jobs as $job)
                    <div class="jobs-row"><div><span class="jobs-badge">{{ \App\Modules\ServiceRequests\RequestData::STATES[$job->state] }}</span><h3>{{ $job->title ?? \App\Modules\ServiceRequests\RequestData::decode($job->draft_data)['title'] ?? 'Zlecenie' }}</h3>
                        <p class="meta">Wersja {{ $job->draft_version }} · {{ $job->offer_count }} ofert · {{ substr($job->updated_at,0,16) }}</p></div>
                        <x-ui.button secondary :href="route('jobs.admin.show',$job->public_id)">Otwórz zlecenie</x-ui.button></div>
                @empty <div class="jobs-empty"><h3>Brak zleceń w tym widoku</h3></div>@endforelse
                <x-ui.pagination :paginator="$jobs" />
            </section>
        @elseif($tab==='cases')
            <section class="panel jobs-content"><div class="jobs-section-head"><h2>Zgłoszenia i odwołania</h2>
                <form class="jobs-sort" method="get" action="{{ route('jobs.admin.index') }}"><input type="hidden" name="tab" value="cases"><label class="jobs-field"><span class="sr-only">Typ zgłoszenia</span><select name="kind"><option value="">Wszystkie typy</option>
                    @foreach(\App\Modules\ServiceRequests\RequestCases::KINDS as $value=>$label)<option value="{{ $value }}" @selected(request('kind')===$value)>{{ $label }}</option>@endforeach</select></label><x-ui.button secondary type="submit">Filtruj</x-ui.button></form></div>
                @forelse($cases as $case)
                    <div class="jobs-row"><div><h3>{{ \App\Modules\ServiceRequests\RequestCases::KINDS[$case->kind] }}</h3><p class="meta">{{ $case->title }} · {{ \App\Modules\ServiceRequests\RequestCases::STATES[$case->state] }}</p></div><x-ui.button secondary :href="route('jobs.admin.case',$case->public_id)">Otwórz sprawę</x-ui.button></div>
                @empty<p class="meta">Brak spraw w tym widoku.</p>@endforelse
                <x-ui.pagination :paginator="$cases" />
            </section>
        @elseif($tab==='audit')
            <section class="panel jobs-content"><h2>Historia zdarzeń</h2>
                <ul class="jobs-history">@forelse($log as $event)<li><strong>{{ \App\Modules\ServiceRequests\RequestData::eventLabel($event->kind) }}</strong> <time>{{ substr($event->created_at,0,16) }}</time>
                    <a class="text-link" href="{{ route('jobs.admin.show',$event->public_id) }}">Zlecenie</a></li>@empty<li>Brak zdarzeń</li>@endforelse</ul>
                <x-ui.pagination :paginator="$log" />
            </section>
        @elseif($tab==='offers')
            <section class="panel jobs-content"><h2>Statusy ofert</h2>
                @forelse($offers as $offer)<div class="jobs-row"><div><h3>{{ $offer->name }}</h3><p class="meta">{{ \App\Modules\ServiceRequests\RequestOffers::STATES[$offer->state] }} · wersja {{ $offer->version }}</p></div><a class="text-link" href="{{ route('jobs.admin.show',$offer->public_id) }}">{{ $offer->title }}</a></div>
                @empty<p class="meta">Brak złożonych ofert.</p>@endforelse
                <x-ui.pagination :paginator="$offers" />
            </section>
        @else
            <section class="panel jobs-content"><h2>{{ $tab==='invites' ? 'Zaproszenia do złożeń ofert' : 'Dopasowania firm' }}</h2>
                @forelse($matches as $match)<div class="jobs-row"><div><h3>{{ $match->name }}</h3><p class="meta">{{ $match->score }} / 100 @if($match->invited_at) · Zaproszenie {{ substr($match->invited_at,0,10) }}@endif</p></div><a class="text-link" href="{{ route('jobs.admin.show',$match->public_id) }}">{{ $match->title }}</a></div>
                @empty<p class="meta">Brak dopasowań w tym widoku.</p>@endforelse
                <x-ui.pagination :paginator="$matches" />
            </section>
        @endif
    </div>
</x-layouts.admin>
