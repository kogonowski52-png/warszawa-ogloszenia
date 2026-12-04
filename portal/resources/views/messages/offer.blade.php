@if($thread->company_site_id)
    <div class="message-offer-card"><div><strong>{{ $thread->listing_title }}</strong>
        @if($companySite)<a class="text-link" href="{{ \App\Modules\Companies\CompanyData::url($companySite) }}">Otwórz wizytówkę</a>
        @else<p class="meta">Wizytówka jest niedostępna.</p>@endif
        @if($jobOffer ?? null)<a class="text-link" href="{{ route('jobs.offer.show',[$jobOffer->job_id,$jobOffer->offer_id]) }}">Oferta do zlecenia</a>
            <a class="text-link" href="{{ route('jobs.offer.print',[$jobOffer->job_id,$jobOffer->offer_id]) }}">Kosztorys</a>@endif
    </div></div>
@else
<div class="message-offer-card">
    @if($offer?->coverUrl())<img src="{{ $offer->coverUrl() }}" width="140" height="90" alt="" decoding="async">@endif
    <div>
        <strong>{{ $offer?->title ?? (in_array($status,['expired','completed'],true) ? $thread->listing_title : 'Ogłoszenie niedostępne') }}</strong>
        @if($offer)
            <p class="price">{{ $offer->priceLabel() }}</p><p class="meta">{{ $offer->location?->name }} · {{ $offer->status === 'reserved' ? 'Zarezerwowane' : 'Aktywne' }}</p>
            <a class="text-link" href="{{ $offer->url() }}">Otwórz ogłoszenie</a>
        @else
            <p class="meta">{{ match($status) {'expired'=>'Oferta wygasła.', 'completed'=>'Oferta została zakończona.', 'deleted'=>'Oferta została usunięta.', default=>'Oferta jest obecnie niedostępna.'} }}</p>
        @endif
    </div>
</div>
@endif
