@props(['label', 'parents' => []])
<nav class="crumb" aria-label="Ścieżka">
    <a href="{{ rtrim(route('home'), '/') }}/">Strona główna</a>
    @foreach($parents as $name => $url)
        <span aria-hidden="true">/</span><a href="{{ $url }}">{{ $name }}</a>
    @endforeach
    <span aria-hidden="true">/</span><span aria-current="page">{{ $label }}</span>
</nav>
