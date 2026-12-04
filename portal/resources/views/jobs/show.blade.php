@php
    $url = \App\Modules\ServiceRequests\RequestData::url($job);
    $description = \Illuminate\Support\Str::limit(preg_replace('/\s+/u',' ',$data['description']) ?? $data['description'],150);
    $price = isset($data['budget']) ? \App\Modules\ServiceRequests\RequestData::price($data['budget']['mode'],$data['budget']['low'],$data['budget']['high']) : null;
    $parents = ['Giełda zleceń'=>route('jobs.index')];
    if($category?->is_active) $parents[$category->name] = route('jobs.landing',$category->slug);
@endphp
<x-layouts.public :title="$job->title" :description="$description" :canonical="$url" :noindex="$job->state !== 'active'" :image="$job->public_cover ? route('jobs.image',[$job->public_id,$job->public_cover,1280]) : null">
    <div class="wrap jobs-page">
        <x-ui.breadcrumb :parents="$parents" :label="$job->title" />
        <x-ui.form-feedback />
        <header class="jobs-section-head jobs-detail-head">
            <div><div class="jobs-actions"><span class="jobs-badge">{{ \App\Modules\ServiceRequests\RequestData::STATES[$job->state] }}</span>@if($job->schedule==='urgent')<span class="jobs-badge urgent">Pilne</span>@endif</div>
            <h1>{{ $job->title }}</h1>
            <p class="jobs-card-place"><x-ui.icon name="pin" :size="17" />{{ $job->remote_work ? 'Zlecenie zdalne' : ($place->name ?? 'Warszawa i okolice') }}@if(!empty($data['area_note'])) · {{ $data['area_note'] }}@endif</p></div>
            <button class="btn secondary" type="button" data-job-share="{{ $url }}" hidden><x-ui.icon name="link" :size="17" /> Udostępnij</button><span class="sr-only" data-share-status role="status"></span>
        </header>
        <div class="jobs-detail">
            <div class="jobs-flow">
                @if($photos->isNotEmpty())
                    <section class="panel jobs-gallery" aria-label="Zdjęcia zlecenia">
                        @foreach($photos as $photo)
                            <a href="{{ route('jobs.image',[$job->public_id,$photo->public_id,1280]) }}"><img width="760" height="480" loading="{{ $loop->first ? 'eager' : 'lazy' }}" src="{{ route('jobs.image',[$job->public_id,$photo->public_id,$loop->first?1280:240]) }}" alt="Zdjęcie prac {{ $loop->iteration }}"></a>
                        @endforeach
                    </section>
                @endif
                <div class="panel jobs-content">@include('jobs.snapshot')</div>
            </div>
            <aside class="jobs-flow">
                <section class="panel jobs-aside jobs-content">
                    <div>
                        <p class="meta">Budżet zlecenia</p><h2>{{ $price ?? 'Do uzgodnienia' }}</h2>
                        <p class="meta">Opublikowano {{ substr($job->published_at,0,10) }} · {{ $job->offer_count }} ofert</p>
                    </div>
                    <dl class="jobs-facts aside"><div><dt>Przyjmowanie ofert do</dt><dd>{{ substr($job->closes_at,0,10) }}</dd></div>
                        <div><dt>Klient</dt><dd>Konto z potwierdzonym adresem e-mail</dd></div>
                        @if(!empty($data['verified_only']))<div><dt>Oferty</dt><dd>Od zweryfikowanych firm</dd></div>@endif</dl>
                    @if($job->state==='active')
                        @if($businesses->isNotEmpty())
                            @foreach($businesses as $firm)<x-ui.button :href="route('jobs.business.offer',[$firm->public_id,$job->public_id])">Złóż ofertę · {{ $firm->name }}</x-ui.button>@endforeach
                        @elseif(auth()->id() === $job->owner_id)
                            <x-ui.button :href="route('jobs.customer',$job->public_id)">Zarządzaj zleceniem</x-ui.button>
                        @else
                            <x-ui.button :href="route('business.index')">Przejdź do panelu firmy</x-ui.button>
                        @endif
                    @endif
                    @auth
                        <form method="post" action="{{ route('jobs.bookmark',$job->public_id) }}">@csrf<input type="hidden" name="saved" value="{{ $saved ? 0 : 1 }}"><x-ui.button secondary type="submit">{{ $saved ? 'Usuń z zapisanych' : 'Zapisz zlecenie' }}</x-ui.button></form>
                    @endauth
                </section>
                <section class="panel jobs-content jobs-aside"><h2>Bezpieczna współpraca</h2><p>Uzgadniaj warunki w komunikatorze. Kontakt i dokładne miejsce prac klient udostępnia wybranym wykonawcom.</p>
                    @auth
                    <details><summary>Zgłoś zlecenie</summary>
                        <form class="jobs-form" method="post" action="{{ route('jobs.report',$job->public_id) }}">@csrf
                            <label class="jobs-field">Powód<select name="kind">@foreach(\Illuminate\Support\Arr::only(\App\Modules\ServiceRequests\RequestCases::KINDS,['spam','duplicate','category','privacy','fraud']) as $value=>$label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select></label>
                            <label class="jobs-field">Opis<textarea name="reason" required minlength="8" maxlength="900"></textarea></label>
                            <x-ui.button secondary type="submit">Wyślij zgłoszenie</x-ui.button>
                        </form>
                    </details>
                    @endauth
                </section>
            </aside>
        </div>
        @if($similar->isNotEmpty())<section class="jobs-related"><h2>Podobne zlecenia</h2><div class="jobs-grid">@foreach($similar as $item)@include('jobs.card')@endforeach</div></section>@endif
        <x-ui.ad-slot placement="jobs-detail-inline" :context="['category'=>$category?->slug,'location'=>$place?->slug,'view'=>'detail']" />
    </div>
</x-layouts.public>
