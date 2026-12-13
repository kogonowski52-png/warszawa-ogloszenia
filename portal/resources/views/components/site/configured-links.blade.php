@props(['links', 'icons' => false])
@foreach($links as $link)
    <a href="{{ $link['url'] }}" @if($link['target'] === 'external') rel="noopener noreferrer" @endif @if(request()->routeIs($link['target'])) aria-current="page" @endif>
        @if($icons)<x-ui.icon :name="$link['icon']" /> @endif{{ $link['label'] }}
    </a>
@endforeach
