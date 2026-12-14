<x-layouts.public :title="$author->display_name" :canonical="route('cms.author',$author->slug)">
    <div class="wrap cms-page">
        @include('cms.nav')
        <header class="cms-profile cms-masthead">
            @if($author->avatar)<img src="{{ route('cms.media',[$author->avatar,320]) }}" alt="{{ $author->avatar_alt }}" width="132" height="132">@endif
            <div><h1>{{ $author->display_name }}</h1><p>{{ $author->specialty }}</p></div>
        </header>
        <div class="panel cms-author-biography">
            @if($author->biography)<p>{{ $author->biography }}</p>@endif
            @if($author->experience)<p>{{ $author->experience }}</p>@endif
            @foreach(\App\Modules\Cms\Cms::decode($author->links) as $url)<a class="text-link" href="{{ $url }}" rel="noopener noreferrer">{{ parse_url($url, PHP_URL_HOST) }}</a>@endforeach
        </div>
        <section class="cms-band"><h2>Opublikowane materiały</h2>@include('cms.cards') {{ $articles->links() }}</section>
    </div>
</x-layouts.public>
