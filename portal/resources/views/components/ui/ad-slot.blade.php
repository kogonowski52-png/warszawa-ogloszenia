@props(['campaign' => null])
@if (config('portal.features.advertising') && $campaign)
    <aside class="ad-slot" aria-label="Reklama">{{ $slot }}</aside>
@endif
