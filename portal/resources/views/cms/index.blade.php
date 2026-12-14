<x-layouts.public :title="$title" :description="$topic->seo_description ?? null" :noindex="!$section && !$topic">
    <div class="wrap cms-page">
        @include('cms.nav')
        <header class="cms-masthead">
            <div><h1>{{ $title }}</h1>@if(!empty($topic->description))<p>{{ $topic->description }}</p>@endif</div>
            @if($section === 'wydarzenia')<a href="{{ route('cms.calendar') }}">Kalendarz wydarzeń <x-ui.icon name="clock" :size="18" /></a>@endif
        </header>
        @if(!empty($topic->cover))
            <img class="cms-topic-image" src="{{ route('cms.media',[$topic->cover,760]) }}" alt="{{ $topic->cover_alt }}">
            <nav class="cms-topic-list" aria-label="Podkategorie">
                @foreach($categories->where('parent_id',$topic->id) as $child)<a href="{{ route('cms.topic',$child->slug) }}">{{ $child->label }}</a>@endforeach
            </nav>
        @endif
        <form class="panel cms-filters" method="get" action="{{ url()->current() }}" role="search">
            <label>Szukana fraza<input name="q" type="search" minlength="2" maxlength="110" value="{{ $filters['q'] ?? '' }}"></label>
            <label>Kategoria<select name="kategoria"><option value="">Wszystkie</option>@foreach($categories as $category)<option value="{{ $category->slug }}" @selected(($filters['kategoria'] ?? '') === $category->slug)>{{ $category->label }}</option>@endforeach</select></label>
            <label>Typ<select name="typ"><option value="">Wszystkie</option>@foreach(\App\Modules\Cms\Cms::TYPES as $key => [$label])<option value="{{ $key }}" @selected(($filters['typ'] ?? '') === $key)>{{ $label }}</option>@endforeach</select></label>
            <label>Autor<select name="autor"><option value="">Wszyscy</option>@foreach($authors as $id=>$name)<option value="{{ $id }}" @selected((int)($filters['autor'] ?? 0) === $id)>{{ $name }}</option>@endforeach</select></label>
            <label>Lokalizacja<select name="lokalizacja"><option value="">Wszystkie</option>@foreach($locations as $id=>$name)<option value="{{ $id }}" @selected((int)($filters['lokalizacja'] ?? 0) === $id)>{{ $name }}</option>@endforeach</select></label>
            <label>Tag<input name="tag" value="{{ $filters['tag'] ?? '' }}" maxlength="90"></label>
            <label>Od<input type="date" name="od" value="{{ $filters['od'] ?? '' }}"></label>
            <label>Do<input type="date" name="do" value="{{ $filters['do'] ?? '' }}"></label>
            <label>Sortowanie<select name="sort">
                <option value="latest">Najnowsze</option><option value="oldest" @selected(($filters['sort'] ?? '') === 'oldest')>Najstarsze</option>
                <option value="event" @selected(($filters['sort'] ?? '') === 'event')>Termin wydarzenia</option>
            </select></label>
            <x-ui.button type="submit"><x-ui.icon name="search" :size="18" /> Szukaj</x-ui.button>
        </form>
        @if($articles->isEmpty())<div class="panel cms-empty"><h2>Brak materiałów</h2><p>Zmień kryteria wyszukiwania lub wróć do aktualności.</p><a class="text-link" href="{{ route('cms.index','aktualnosci') }}">Przejdź do aktualności</a></div>
        @else @include('cms.cards') {{ $articles->links() }} @endif
    </div>
</x-layouts.public>
