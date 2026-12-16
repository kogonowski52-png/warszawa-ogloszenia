<nav class="cms-nav" aria-label="Redakcja portalu">
    @foreach(\App\Modules\Cms\Cms::SECTIONS as $value => $label)
        <a href="{{ route('cms.index', $value) }}" @if(request()->route('section') === $value) aria-current="page" @endif>{{ $label }}</a>
    @endforeach
    <a href="{{ route('cms.authors') }}">Autorzy</a>
    <a href="{{ route('cms.search') }}"><x-ui.icon name="search" :size="17" /> Szukaj</a>
</nav>
