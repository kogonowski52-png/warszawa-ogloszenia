@php
    $guestJob = $job->guest_owner_id !== null;
    $jobRoute = $guestJob ? 'guest.job.' : 'jobs.';
    $title = $job->title ?? $draft['title'] ?? 'Nowe zlecenie';
    $url = static fn($action) => route($jobRoute.'lifecycle',[$job->public_id,$action]);
@endphp
<x-layouts.account :title="$title" focus-mode>
    <div class="jobs-flow">
        <div class="jobs-actions"><a class="text-link" href="{{ route($guestJob ? 'guest.index' : 'jobs.mine') }}">Moje zlecenia</a><span class="jobs-badge">{{ \App\Modules\ServiceRequests\RequestData::STATES[$job->state] }}</span>
            @if(in_array($job->state,\App\Modules\ServiceRequests\RequestEditor::EDITABLE,true))<x-ui.button secondary :href="route('jobs.editor',[$job->public_id,1])">Edytuj zlecenie</x-ui.button>@endif
            @if($job->published_version>0 && $job->public_listing && in_array($job->state,\App\Modules\ServiceRequests\RequestData::PUBLIC_STATES,true))<x-ui.button secondary :href="\App\Modules\ServiceRequests\RequestData::url($job)">Zobacz na giełdzie</x-ui.button>@endif
        </div>
        <section class="panel jobs-content">
            <div class="jobs-section-head"><div><h2>Otrzymane oferty</h2><p class="meta">{{ $job->offer_count }} złożonych ofert @if($job->closes_at) · do {{ substr($job->closes_at,0,10) }}@endif</p></div>
            @if($offers->isNotEmpty())<x-ui.button :href="route($jobRoute.'compare',$job->public_id)">Porównaj wykonawców</x-ui.button>@endif</div>
            @forelse($offers as $offer)
                <div class="jobs-row"><div><a class="text-link" href="{{ route($jobRoute.'offer.show',[$job->public_id,$offer->public_id]) }}">{{ $offer->company_name }}</a><p class="meta">{{ \App\Modules\ServiceRequests\RequestOffers::STATES[$offer->state] }} · Wersja {{ $offer->version }}</p></div>
                    @if($available && !in_array($offer->state,['withdrawn','rejected','expired'],true))
                        @php($allowed = \App\Modules\ServiceRequests\RequestData::decode($permissions->get($offer->company_id)?->fields))
                        <details><summary>Udostępnij kontakt</summary>
                            <form method="post" class="jobs-form" action="{{ route($jobRoute.'consent',[$job->public_id,$offer->company_public_id]) }}">@csrf
                                <div class="jobs-checks">@foreach($available as $field)<label><input type="checkbox" name="fields[]" value="{{ $field }}" @checked(in_array($field,$allowed,true))> {{ \App\Modules\ServiceRequests\RequestData::CONTACT[$field] }}</label>@endforeach</div>
                                <x-ui.button secondary type="submit">Zapisz zakres udostępnienia</x-ui.button>
                            </form>
                        </details>
                    @endif
                </div>
            @empty
                <p>Oferty firm pojawią się tutaj po ich złożeniu.</p>
            @endforelse
        </section>
        @if($award)
            <section class="panel jobs-content"><h2>Wybrany wykonawca</h2><p><strong>{{ $company->name ?? 'Firma z wybranej oferty' }}</strong> · wersja {{ $award->offer_version }}</p>
                @if($award->agreed_start)<p>Uzgodniony termin {{ $award->agreed_start }}</p>@endif
                @if($job->state==='selected')<p class="meta">Czekamy na potwierdzenie firmy do {{ substr($award->confirm_by,0,10) }}.</p>@endif
                @if($job->state==='submitted')<form method="post" action="{{ $url('finish') }}">@csrf<x-ui.button type="submit">Potwierdź zakończenie prac</x-ui.button></form>@endif
                @if($job->state==='completed' && $company && ! $guestJob)<x-ui.button :href="route('companies.review',$company->public_id)">Wystaw opinię po realizacji</x-ui.button>@endif
                @include('jobs.lifecycle-forms',['party'=>'customer','actionUrl'=>$url,'caseUrl'=>route($jobRoute.'case',$job->public_id)])
            </section>
        @endif
        @if($matches->isNotEmpty() && $job->state==='active')
            <section class="panel jobs-content"><h2>Pasujące firmy</h2>
                @foreach($matches as $match)<div class="jobs-row"><div><a class="text-link" href="{{ \App\Modules\Companies\CompanyData::url($match) }}">{{ $match->name }}</a>
                    <p class="meta">{{ implode(' · ',\App\Modules\ServiceRequests\RequestData::decode($match->reasons)) }}</p></div>
                    @if($match->invited_at)<span class="jobs-badge">Zaproszona</span>@else<form method="post" action="{{ route($jobRoute.'invite',[$job->public_id,$match->public_id]) }}">@csrf<x-ui.button secondary type="submit">Zaproś do złożenia oferty</x-ui.button></form>@endif
                </div>@endforeach
            </section>
        @endif
        @if($photos->isNotEmpty())<section class="panel jobs-content"><h2>Zdjęcia zlecenia</h2><div class="jobs-photo-controls">
            @foreach($photos as $photo)<figure><a href="{{ route($jobRoute.'customer.image',[$job->public_id,$photo->public_id,1280]) }}"><img src="{{ route($jobRoute.'customer.image',[$job->public_id,$photo->public_id,240]) }}" alt="Zdjęcie {{ $loop->iteration }}" width="240" height="145" loading="lazy"></a><figcaption class="meta">{{ $photo->private ? 'Prywatne' : 'Do publikacji' }}</figcaption></figure>@endforeach
        </div></section>@endif
        <section class="panel jobs-content"><h2>Historia zlecenia</h2>
            @if($events->isNotEmpty())<ul class="jobs-history">@foreach($events as $event)
                @php($eventData = \App\Modules\ServiceRequests\RequestData::decode($event->details))
                <li><strong>{{ \App\Modules\ServiceRequests\RequestData::eventLabel($event->kind) }}</strong> <time>{{ substr($event->created_at,0,16) }}</time>
                    @if(str_starts_with($event->kind,'moderation.') && isset($eventData['reason']))<p>{{ $eventData['reason'] }}</p>@endif
                </li>@endforeach</ul>@else<p class="meta">Brak zmian statusu.</p>@endif
            @if(in_array($job->review_state,['changes','rejected'],true))<details><summary>Odwołaj się od moderacji</summary>
                <form method="post" class="jobs-form" action="{{ route($jobRoute.'case',$job->public_id) }}">@csrf<input type="hidden" name="kind" value="appeal">
                    <label class="jobs-field">Uzasadnienie<textarea name="reason" minlength="8" maxlength="900" required></textarea></label><x-ui.button secondary type="submit">Wyślij odwołanie</x-ui.button>
                </form></details>@endif
            <div class="jobs-actions">@foreach(\App\Modules\ServiceRequests\RequestWorkflow::OWNER_ACTIONS as $action=>[$from,$target,$label])
                @if(in_array($job->state,$from,true))<form method="post" action="{{ $url($action) }}">@csrf<x-ui.button type="submit" secondary>{{ $label }}</x-ui.button></form>@endif
            @endforeach</div>
        </section>
    </div>
</x-layouts.account>
