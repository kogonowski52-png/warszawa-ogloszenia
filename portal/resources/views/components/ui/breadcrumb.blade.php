@props(['label'])
<nav class="crumb" aria-label="Ścieżka">
    <a href="{{ rtrim(route('home'), '/') }}/">Strona główna</a><span aria-hidden="true">/</span><span aria-current="page">{{ $label }}</span>
</nav>
