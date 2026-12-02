@props(['href' => null, 'secondary' => false, 'type' => 'button'])
@if ($href)
    <a href="{{ $href }}" {{ $attributes->class(['btn', 'secondary' => $secondary, 'primary' => ! $secondary]) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->class(['btn', 'secondary' => $secondary, 'primary' => ! $secondary]) }}>{{ $slot }}</button>
@endif
