<div class="catalog-menu-content">
    <div class="catalog-menu-controls">
        <label for="catalog-menu-query">Znajdź kategorię</label>
        <input id="catalog-menu-query" type="search" maxlength="70" placeholder="np. Motoryzacja" data-menu-filter>
        <a class="text-link" href="{{ route('categories') }}">Całe drzewo</a>
    </div>
    <div class="catalog-menu-grid">
        @foreach($roots as $root)
            <section data-menu-item>
                <h3><a href="{{ route('catalog.category',$root->slug) }}"><x-ui.icon :name="$root->icon" :size="18" /> {{ $root->name }}</a></h3>
                @foreach($groups->get($root->id,collect())->take(4) as $child)
                    <a href="{{ route('catalog.category',$child->slug) }}">{{ $child->name }}</a>
                @endforeach
            </section>
        @endforeach
    </div>
    @if($popular->isNotEmpty() || count($recent))
        <div class="catalog-menu-shelves">
            @if($popular->isNotEmpty())<div><h3>Popularne kategorie</h3>
                @foreach($popular as $item)<a href="{{ route('catalog.category',$item->slug) }}">{{ $item->name }}</a>@endforeach
            </div>@endif
            @if(count($recent))<div><h3>Ostatnio przeglądane</h3>
                @foreach($recent as $slug=>$name)<a href="{{ route('catalog.category',$slug) }}">{{ $name }}</a>@endforeach
            </div>@endif
        </div>
    @endif
</div>
