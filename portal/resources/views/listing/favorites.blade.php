<x-layouts.public title="Ulubione ogłoszenia">
    <div class="wrap page">
        <x-ui.breadcrumb label="Ulubione" />
        <h1>Ulubione ogłoszenia ({{ $total }})</h1>
        @guest<p class="meta">Zaloguj się, aby złączyć zapisane ogłoszenia z kontem.</p>@endguest
        <x-ui.form-feedback />
        <form class="panel listing-filters" method="get" action="{{ route('favorites') }}">
            <div class="field"><label for="favorite_status">Dostępność</label><select name="status" id="favorite_status">
                <option value="">Wszystkie</option><option value="active" @selected(($data['status'] ?? '')==='active')>Aktywne</option><option value="ended" @selected(($data['status'] ?? '')==='ended')>Zakończone lub niedostępne</option>
            </select></div>
            <div class="field"><label for="favorite_sort">Sortowanie</label><select name="sort" id="favorite_sort">
                @foreach(['new'=>'Ostatnio dodane','old'=>'Najstarsze','price'=>'Cena rosnąco'] as $key=>$label)<option value="{{ $key }}" @selected(($data['sort'] ?? 'new')===$key)>{{ $label }}</option>@endforeach
            </select></div>
            <x-ui.button type="submit" secondary>Filtruj</x-ui.button>
        </form>
        @if($items->isEmpty())
            <x-ui.empty title="Brak zapisanych ogłoszeń" description="Zapisuj interesujące oferty i wracaj do nich w dowolnym momencie." />
        @else
            <div class="listing-grid">
            @foreach($items as $item)
                <div class="favorite-card">
                    @if(in_array($item->id,$active,true))
                        <x-market.card :listing="$item" />
                    @else
                        <article class="panel account-panel"><h2>{{ in_array($item->status,['expired','completed'],true) ? $item->title : 'Ogłoszenie niedostępne' }}</h2><p class="meta">Status · {{ \App\Modules\Listings\Listing::STATUSES[$item->status] }}</p></article>
                    @endif
                    <form method="post" action="{{ route('favorites.remove',$item->public_id) }}">@csrf @method('DELETE') <x-ui.button type="submit" secondary>Usuń z ulubionych</x-ui.button></form>
                </div>
            @endforeach
            </div>
            {{ $items->links('components.ui.pagination') }}
        @endif
    </div>
</x-layouts.public>
