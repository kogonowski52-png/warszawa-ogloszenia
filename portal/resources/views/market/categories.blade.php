<x-layouts.public title="Kategorie" :canonical="request()->url()">
    <div class="wrap page">
        <x-ui.breadcrumb label="Kategorie" />
        <h1>Kategorie ogłoszeń</h1>
        @if($categories->isEmpty())
            <x-ui.empty title="Brak kategorii" description="Kategorie pojawią się po wczytaniu słownika portalu." />
        @else
            <div class="taxonomy">
                @foreach($categories as $category)
                    <section class="panel">
                        <h2><a href="{{ route('search', ['kategoria' => $category->slug]) }}">{{ $category->name }}</a></h2>
                        @if($category->children->isNotEmpty())
                            <ul>@foreach($category->children as $child)<li><a href="{{ route('search', ['kategoria' => $child->slug]) }}">{{ $child->name }}</a></li>@endforeach</ul>
                        @endif
                        <a class="text-link" href="{{ route('search', ['kategoria' => $category->slug]) }}">Przejrzyj ogłoszenia <x-ui.icon name="arrow" :size="15" /></a>
                    </section>
                @endforeach
            </div>
            {{ $categories->links('components.ui.pagination') }}
        @endif
        <x-ui.ad-slot placement="listing-categories" />
    </div>
</x-layouts.public>
