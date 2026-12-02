@props(['campaign' => null, 'placement' => 'home', 'context' => []])
@if (config('portal.features.advertising') && $campaign)
    <aside class="ad-slot" data-placement="{{ $placement }}" aria-label="Reklama" data-category="{{ $context['category'] ?? '' }}" data-location="{{ $context['location'] ?? '' }}" data-view="{{ $context['view'] ?? '' }}" data-device="responsive">{{ $slot }}</aside>
@endif
