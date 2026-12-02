@props(['campaign' => null, 'placement' => 'home'])
@if (config('portal.features.advertising') && $campaign)
    <aside class="ad-slot" data-placement="{{ $placement }}" aria-label="Reklama">{{ $slot }}</aside>
@endif
