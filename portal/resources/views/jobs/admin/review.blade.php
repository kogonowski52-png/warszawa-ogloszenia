<x-layouts.admin title="Moderacja zlecenia">
    <div class="jobs-flow">
        @include('jobs.admin.nav')
        <header class="jobs-section-head"><div><h2>{{ $candidate['title'] ?? $job->title }}</h2><p class="meta">{{ \App\Modules\ServiceRequests\RequestData::STATES[$job->state] }} · {{ $job->public_id }}</p></div>
            @if($revision)<span class="jobs-badge">Zgłoszona wersja {{ $revision->version }}</span>@endif
        </header>
        <div class="jobs-detail">
            <div class="jobs-flow">
                <section class="panel jobs-content"><h2>Treść do sprawdzenia</h2>
                    @include('jobs.snapshot',['data'=>$candidate])
                    @if($photos->isNotEmpty())<div class="jobs-photo-controls">@foreach($photos as $photo)<figure>
                        <a href="{{ route('jobs.admin.image',[$job->public_id,$photo->public_id,1280]) }}"><img src="{{ route('jobs.admin.image',[$job->public_id,$photo->public_id,240]) }}" alt="Zdjęcie do moderacji {{ $loop->iteration }}" width="240" height="145"></a>
                    </figure>@endforeach</div>@endif
                </section>
                @if($active && $revision?->version !== $job->published_version)
                    <details class="panel jobs-content"><summary>Obecnie opublikowana wersja {{ $job->published_version }}</summary><h2>{{ $active['title'] }}</h2>@include('jobs.snapshot',['data'=>$active])</details>
                @endif
            </div>
            <aside class="jobs-flow">
                <section class="panel jobs-content"><h2>Sygnały do weryfikacji</h2><ul class="jobs-history">
                    @forelse(\App\Modules\ServiceRequests\RequestData::decode($job->flags) as $flag)<li>{{ $flag }}</li>@empty<li>Brak sygnałów automatycznych.</li>@endforelse
                </ul></section>
                @if($job->review_state==='pending' || in_array($job->state,['active','closed'],true))
                    <section class="panel jobs-content"><h2>Decyzja moderatora</h2>
                        <form class="jobs-form" method="post" action="{{ route('jobs.admin.moderate',$job->public_id) }}">@csrf
                            <input name="version" type="hidden" value="{{ $job->draft_version }}">
                            <label class="jobs-field">Działanie<select name="action">
                                @if($job->review_state==='pending')<option value="approve">Zatwierdź publikację</option><option value="changes">Poproś o poprawę</option><option value="reject">Odrzuć</option>@endif
                                @if(in_array($job->state,['active','closed'],true))<option value="pause">Wstrzymaj publikację</option>@endif
                            </select></label>
                            <label class="jobs-field">Uzasadnienie<textarea name="reason" minlength="5" maxlength="600" rows="4" required>{{ old('reason') }}</textarea></label>
                            <x-ui.button type="submit">Zapisz decyzję</x-ui.button>
                        </form>
                    </section>
                @endif
                @if($events->isNotEmpty())<section class="panel jobs-content"><h2>Poprzednie decyzje</h2><ul class="jobs-history">
                    @foreach($events as $event)<li><strong>{{ \App\Modules\ServiceRequests\RequestData::eventLabel($event->kind) }}</strong><p>{{ \App\Modules\ServiceRequests\RequestData::decode($event->details)['reason'] ?? '' }}</p></li>@endforeach
                </ul></section>@endif
            </aside>
        </div>
    </div>
</x-layouts.admin>
