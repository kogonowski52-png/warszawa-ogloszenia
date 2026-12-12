@props(['placement', 'context' => []])
@php
    $ad = app(\App\Modules\Advertising\AdDelivery::class)->slot(request(), $placement, $context);
    $sense = app(\App\Modules\Advertising\AdSense\Delivery::class)->candidate(request(), $placement, $context, $ad);
@endphp
@if($sense)
    @include('adsense.slot', ['sense' => $sense, 'ad' => $ad, 'placement' => $placement])
@elseif($ad)
    @include('ads.material', ['ad' => $ad, 'placement' => $placement])
@elseif($slot->isNotEmpty())
    {{ $slot }}
@endif
