<x-layouts.account title="Zapisane wyszukiwania">
    <section class="panel account-panel">
        <div class="section-head"><h2>Moje kryteria</h2><a class="text-link" href="{{ route('search') }}">Szukaj ofert</a></div>
        @forelse($items as $item)
            <article class="catalog-saved-row">
                <div class="section-head"><h3>{{ $item->name }}</h3><x-ui.button :href="route('search',$item->filters)" secondary>Uruchom</x-ui.button></div>
                <p class="meta">{{ collect($item->filters)->filter(fn($value)=>is_scalar($value))->take(5)->implode(' · ') }}</p>
                <details><summary>Edytuj ustawienia</summary>
                    <form class="account-form" method="post" action="{{ route('search.saved.update',$item->public_id) }}">
                        @csrf @method('PATCH')
                        <x-ui.field name="name" :id="'search-name-'.$item->id" label="Nazwa wyszukiwania" :value="$item->name" maxlength="80" required />
                        <label>Częstotliwość powiadomień<select name="frequency">
                            @foreach($frequencies as $key=>$name)<option value="{{ $key }}" @selected($item->frequency===$key)>{{ $name }}</option>@endforeach
                        </select></label>
                        <a class="text-link" href="{{ route('search',$item->filters+['edycja'=>$item->public_id]) }}">Zmień kryteria w wyszukiwarce</a>
                        <x-ui.button type="submit">Zapisz ustawienia</x-ui.button>
                    </form>
                    <form method="post" action="{{ route('search.saved.remove',$item->public_id) }}">@csrf @method('DELETE')
                        <button class="btn secondary">Usuń zapisane wyszukiwanie</button>
                    </form>
                </details>
            </article>
        @empty
            <x-ui.empty title="Brak zapisanych wyszukiwań" description="Ustaw kryteria w wyszukiwarce, aby ponawiać je z tego miejsca." :href="route('search')" action="Przejdź do wyszukiwania" />
        @endforelse
        {{ $items->links('components.ui.pagination') }}
    </section>
</x-layouts.account>
