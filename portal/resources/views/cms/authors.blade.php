<x-layouts.public title="Autorzy">
    <div class="wrap cms-page">
        @include('cms.nav')
        <header class="cms-masthead"><h1>Autorzy</h1></header>
        @if($authors->isEmpty())<p class="panel cms-empty">Profile pojawią się po zatwierdzeniu przez redakcję.</p>@endif
        <div class="cms-grid">@foreach($authors as $author)<article class="cms-card cms-author-card">
            @if($author->avatar)<img src="{{ route('cms.media',[$author->avatar,320]) }}" alt="" width="90" height="90" loading="lazy">@endif
            <h2><a href="{{ route('cms.author',$author->slug) }}">{{ $author->display_name }}</a></h2><p>{{ $author->specialty }}</p>
        </article>@endforeach</div>
        {{ $authors->links() }}
    </div>
</x-layouts.public>
