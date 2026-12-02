<x-layouts.public title="Historia wyszukiwania" :noindex="true">
    <div class="wrap page">
        <x-ui.breadcrumb label="Historia wyszukiwania" />
        <h1>Historia wyszukiwania</h1>
        <section class="panel account-panel">
            <div class="section-head"><h2>Ostatnie wyszukiwania</h2>
                <form method="post" action="{{ route('search.history.change') }}">@csrf
                    <button class="btn secondary" name="action" value="{{ $enabled ? 'disable' : 'enable' }}">{{ $enabled ? 'Wyłącz historię' : 'Włącz historię' }}</button>
                    @if(count($history) || count($categories))<button class="btn secondary" name="action" value="clear">Wyczyść historię</button>@endif
                </form>
            </div>
            @forelse($history as $key=>$terms)
                <div class="catalog-saved-row"><a href="{{ route('search',$terms) }}">{{ $terms['q'] ?? implode(' · ',array_filter([$terms['kategoria'] ?? null,$terms['lokalizacja'] ?? null])) ?: 'Wyszukiwanie z filtrami' }}</a>
                    <form method="post" action="{{ route('search.history.change') }}">@csrf
                        <input type="hidden" name="action" value="remove"><input type="hidden" name="key" value="{{ $key }}">
                        <button class="btn secondary">Usuń wpis</button>
                    </form>
                </div>
            @empty<p class="meta">{{ $enabled ? 'Nie ma jeszcze zapisanych wpisów w tej sesji.' : 'Zapisywanie historii jest wyłączone.' }}</p>
            @endforelse
        </section>
        @if(count($categories))
            <section class="panel account-panel"><h2>Ostatnio odwiedzane kategorie</h2>
                @foreach($categories as $slug=>$name)
                    <div class="catalog-saved-row"><a href="{{ route('catalog.category',$slug) }}">{{ $name }}</a>
                        <form method="post" action="{{ route('search.history.change') }}">@csrf
                            <input type="hidden" name="action" value="remove"><input type="hidden" name="surface" value="category"><input type="hidden" name="key" value="{{ $slug }}">
                            <button class="btn secondary">Usuń kategorię z historii</button>
                        </form>
                    </div>
                @endforeach
            </section>
        @endif
    </div>
</x-layouts.public>
