<x-layouts.admin :title="'Podgląd newslettera · '.$issue->subject">
    <article class="panel cms-form">
        @unless($issue->template==='plain')<p class="meta">{{ config('app.name') }}</p>@endunless
        <h2>{{ $issue->subject }}</h2>
        @foreach($contents as $paragraph)<p>{{ $paragraph }}</p>@endforeach
        <p class="meta">Stopka wiadomości zawiera link do preferencji i rezygnacji.</p>
    </article>
    <a class="btn secondary" href="{{ route('admin.cms.newsletters') }}">Wróć do wydań</a>
</x-layouts.admin>
