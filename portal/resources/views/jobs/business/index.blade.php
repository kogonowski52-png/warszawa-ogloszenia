<x-layouts.account title="Zlecenia dla firmy" focus-mode>
    <div class="jobs-flow">
        @include('business.nav',['capabilities'=>$caps])
        <div class="jobs-section-head"><div><h2>{{ $site->name }}</h2><p class="meta">Dopasowania, oferty i realizacje</p></div><x-ui.button secondary :href="route('jobs.index')">Otwórz giełdę zleceń</x-ui.button></div>
        <nav class="jobs-tabs" aria-label="Zlecenia dla firmy">
            @foreach($tabs as $key=>$label)
                @if(($key==='limits' && in_array('lead_access',$caps,true)) || ($key==='stats' && array_intersect($caps,['statistics','job_offers'])) || (!in_array($key,['limits','stats'],true) && in_array('job_offers',$caps,true)))
                    <a href="{{ route('jobs.business.index',[$site->public_id,'tab'=>$key]) }}" @if($tab===$key) aria-current="page" @endif>{{ $label }}</a>
                @endif
            @endforeach
        </nav>
        @if(in_array($tab,['matched','invited','bookmarks'],true))
            <section class="panel jobs-content"><h2>{{ $tabs[$tab] }}</h2>
                @forelse($rows as $item)
                    <article class="jobs-row"><div><p class="meta">{{ $item->category_name }} @if($item->location_name) · {{ $item->location_name }}@endif</p><h3><a href="{{ route('jobs.business.offer',[$site->public_id,$item->public_id]) }}">{{ $item->title }}</a></h3>
                        @if($item->score)<p class="meta">{{ implode(' · ',\App\Modules\ServiceRequests\RequestData::decode($item->reasons)) }}</p>@endif
                    </div>
                    <div class="jobs-actions">
                        @if($item->score)<span class="jobs-badge">{{ $item->score }} / 100</span>@endif
                        <x-ui.button :href="route('jobs.business.offer',[$site->public_id,$item->public_id])">Zobacz zlecenie</x-ui.button>
                        @if($item->score)<form method="post" action="{{ route('jobs.business.action',[$site->public_id,$item->public_id,'ignore']) }}">@csrf<x-ui.button type="submit" secondary>Ukryj</x-ui.button></form>@endif
                    </div>
                    </article>
                @empty
                    <div class="jobs-empty"><h3>Brak zleceń w tym widoku</h3><p>Sprawdź aktywne zlecenia na giełdzie albo ustaw preferencje dopasowania.</p></div>
                @endforelse
                <x-ui.pagination :paginator="$rows" />
            </section>
        @elseif($tab==='offers')
            <section class="panel jobs-content">
                <div class="jobs-section-head"><h2>Oferty firmy</h2><form class="jobs-sort" method="get" action="{{ route('jobs.business.index',$site->public_id) }}"><input type="hidden" name="tab" value="offers">
                    <label class="jobs-field"><span class="sr-only">Status oferty</span><select name="state"><option value="">Wszystkie statusy</option>@foreach(\App\Modules\ServiceRequests\RequestOffers::STATES as $value=>$label)<option value="{{ $value }}" @selected($state===$value)>{{ $label }}</option>@endforeach</select></label><x-ui.button secondary type="submit">Filtruj</x-ui.button></form></div>
                @forelse($offers as $offer)
                    <div class="jobs-row"><div><h3>{{ $offer->title }}</h3><p class="meta">{{ \App\Modules\ServiceRequests\RequestOffers::STATES[$offer->state] }} · {{ \App\Modules\ServiceRequests\RequestData::STATES[$offer->job_state] }}</p></div>
                    <x-ui.button secondary :href="route('jobs.business.offer',[$site->public_id,$offer->job_id])">Otwórz ofertę</x-ui.button></div>
                @empty<p>Firma nie zapisała jeszcze ofert w tym widoku.</p>@endforelse
                <x-ui.pagination :paginator="$offers" />
            </section>
        @elseif($tab==='stats')
            <section class="panel jobs-content"><h2>Wyniki firmy</h2><p class="meta">Wartość ofert opisuje ceny z ofert. Rzeczywisty przychód nie jest rozliczany w portalu.</p>
                @include('jobs.metrics',['metrics'=>$metrics])
            </section>
        @elseif($tab==='limits')
            <section class="panel jobs-content"><h2>Aktualna polityka dostępu</h2>
                <dl class="jobs-facts"><div><dt>Składanie ofert</dt><dd>{{ \App\Modules\ServiceRequests\LeadAccess::MODES[$settings['answer_mode']] }}</dd></div>
                <div><dt>Dostęp do kontaktu</dt><dd>{{ \App\Modules\ServiceRequests\LeadAccess::MODES[$settings['contact_mode']] }}</dd></div>
                <div><dt>Przydział przy limicie miesięcznym</dt><dd>{{ $settings['free_quota'] }}</dd></div></dl>
                @include('jobs.grant-table')
            </section>
            <section class="panel jobs-content"><h2>Historia uprawnień</h2>@include('jobs.ledger')</section>
            @if($cases->isNotEmpty())<section class="panel jobs-content"><h2>Sprawy i reklamacje</h2><ul class="jobs-history">
                @foreach($cases as $case)<li><strong>{{ \App\Modules\ServiceRequests\RequestCases::KINDS[$case->kind] }}</strong><p>{{ \App\Modules\ServiceRequests\RequestCases::STATES[$case->state] }} {{ $case->decision }}</p></li>@endforeach
            </ul></section>@endif
        @else
            <section class="panel jobs-content"><h2>Preferowane zlecenia</h2>
                <p class="meta">Ustawienia e-mail działają zgodnie z <a class="text-link" href="{{ route('notifications.preferences') }}">wybranymi kanałami konta</a>.</p>
                <form class="jobs-form" method="post" action="{{ route('jobs.business.preferences',$site->public_id) }}">@csrf
                    <div class="jobs-checks">
                        <input type="hidden" name="enabled" value="0"><label><input type="checkbox" name="enabled" value="1" @checked($prefs['enabled'])> Dopasowuj zlecenia dla firmy</label>
                        <input type="hidden" name="in_app" value="0"><label><input type="checkbox" name="in_app" value="1" @checked($prefs['in_app'] ?? true)> Alerty w portalu</label>
                    </div>
                    <div class="jobs-field-grid">
                        <label class="jobs-field">Kategorie (wiele wyborów)<select name="categories[]" multiple size="6">
                            @foreach($categories as $category)<option value="{{ $category->id }}" @selected(in_array((string)$category->id,array_map('strval',$prefs['categories'] ?? []),true))>{{ $category->name }}</option>@endforeach
                        </select></label>
                        <label class="jobs-field">Dzielnice i miejscowości (wiele wyborów)<select name="places[]" multiple size="6">
                            @foreach($places as $place)<option value="{{ $place->id }}" @selected(in_array((string)$place->id,array_map('strval',$prefs['places'] ?? []),true))>{{ $place->name }}</option>@endforeach
                        </select></label>
                        <label class="jobs-field">Promień działalności<select name="radius"><option value="">Według wizytówki</option>@foreach($radii as $radius)<option value="{{ $radius }}" @selected($radius==($prefs['radius'] ?? null))>{{ $radius }} km</option>@endforeach</select></label>
                        <label class="jobs-field">Preferowany budżet od (zł)<input name="budget_from" inputmode="decimal" value="{{ \App\Modules\Listings\ListingPrice::input($prefs['budget'] ?? null) }}"></label>
                        <label class="jobs-field">Rodzaj terminu (wiele wyborów)<select name="schedules[]" multiple size="4">
                            @foreach(\App\Modules\ServiceRequests\RequestData::SCHEDULES as $value=>$label)<option value="{{ $value }}" @selected(in_array($value,$prefs['schedules'] ?? [],true))>{{ $label }}</option>@endforeach
                        </select></label>
                        <label class="jobs-field">Częstotliwość e-mail<select name="frequency">@foreach(\App\Modules\Notifications\NotificationPreferences::FREQUENCIES as $value=>$label)<option value="{{ $value }}" @selected(($prefs['frequency'] ?? 'off')===$value)>{{ $label }}</option>@endforeach</select></label>
                    </div>
                    <x-ui.button type="submit">Zapisz preferencje</x-ui.button>
                </form>
            </section>
        @endif
        <x-ui.ad-slot placement="jobs-business-overview" :context="['view'=>$tab]" />
    </div>
</x-layouts.account>
