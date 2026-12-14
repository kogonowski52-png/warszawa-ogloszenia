@if($headings->isNotEmpty())
    <nav class="cms-toc" aria-label="Spis treści">
        <h2>Spis treści</h2>
        <ol>@foreach($headings as $index=>$heading)<li><a href="#sekcja-{{ $index }}">{{ $heading['text'] }}</a></li>@endforeach</ol>
    </nav>
@endif
