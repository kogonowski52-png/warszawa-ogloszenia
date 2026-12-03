@php($url = \App\Modules\ServiceRequests\RequestData::url($item))
<article class="jobs-card panel">
    @if($item->public_cover)
        <a class="jobs-card-image" href="{{ $url }}" aria-hidden="true" tabindex="-1"><img src="{{ route('jobs.image',[$item->public_id,$item->public_cover,1280]) }}" alt="" width="500" height="240" loading="lazy"></a>
    @endif
    <div class="jobs-card-body">
        <div class="jobs-card-meta"><span>{{ $item->category_name }}</span>@if($item->schedule==='urgent')<span class="jobs-badge urgent">Pilne</span>@endif</div>
        <h3><a href="{{ $url }}">{{ $item->title }}</a></h3>
        <p class="jobs-card-place"><x-ui.icon name="pin" :size="16" />{{ $item->remote_work ? 'Zdalnie' : $item->location_name }}</p>
        <div class="jobs-card-foot">
            <div><strong>{{ $item->budget_public_low === null && $item->budget_public_high === null ? 'Budżet do uzgodnienia' : \App\Modules\ServiceRequests\RequestData::price($item->budget_mode,$item->budget_public_low,$item->budget_public_high) }}</strong><span>{{ $item->offer_count }} {{ $item->offer_count === 1 ? 'oferta' : (in_array($item->offer_count % 10,[2,3,4],true) && !in_array($item->offer_count % 100,[12,13,14],true) ? 'oferty' : 'ofert') }}</span></div>
            <a class="jobs-arrow" href="{{ $url }}" aria-label="Zobacz zlecenie {{ $item->title }}"><x-ui.icon name="arrow" :size="18" /></a>
        </div>
    </div>
</article>
