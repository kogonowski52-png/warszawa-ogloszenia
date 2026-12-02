@props(['type' => 'status'])
<div {{ $attributes->class(['notice', 'notice-error' => $type === 'alert']) }} role="{{ $type }}">{{ $slot }}</div>
