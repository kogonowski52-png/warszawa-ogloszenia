<x-layouts.admin title="Ogłoszenia">
    <section class="panel account-panel listing-admin-links">
        <h2 class="sr-only">Operacje ogłoszeń</h2>
        <x-ui.button :href="route('admin.listings.index',['status'=>'awaiting_moderation'])">Kolejka moderacji</x-ui.button>
        @can('listings.reports')<x-ui.button :href="route('admin.listings.reports')" secondary>Zgłoszenia nadużyć</x-ui.button>@endcan
        @can('listings.rules')<x-ui.button :href="route('admin.listings.policy')" secondary>Limity i polityka</x-ui.button>@endcan
        <x-ui.button :href="route('admin.listings.export',$filters)" secondary>Pobierz raport CSV</x-ui.button>
    </section>
    <dl class="stats listing-stat-metrics">
        @foreach(['published','awaiting_moderation','needs_changes','rejected','expired','paused'] as $status)
            <div><dt><a href="{{ route('admin.listings.index',['status'=>$status]) }}">{{ \App\Modules\Listings\Listing::STATUSES[$status] }}</a></dt><dd>{{ $counts[$status] ?? 0 }}</dd></div>
        @endforeach
    </dl>
    <section class="panel account-panel">
        <h2>{{ ($filters['status'] ?? '') === 'awaiting_moderation' ? 'Kolejka moderacji' : 'Lista ogłoszeń' }}</h2>
        <form class="admin-filters listing-admin-filters" action="{{ route('admin.listings.index') }}" method="get" aria-label="Filtry ogłoszeń">
            <x-ui.field name="q" label="Szukaj w ogłoszeniach" :value="$filters['q'] ?? ''" maxlength="80" placeholder="Tytuł lub identyfikator" />
            <div class="field"><label for="admin_listing_status">Status</label><select id="admin_listing_status" name="status"><option value="">Wszystkie</option>
                @foreach(\App\Modules\Listings\Listing::STATUSES as $value=>$label)<option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>@endforeach
            </select></div>
            <div class="field"><label for="admin_listing_category">Kategoria</label><select id="admin_listing_category" name="category"><option value="">Wszystkie</option>
                @foreach($categories as $category)<option value="{{ $category->id }}" @selected((int)($filters['category'] ?? 0)===$category->id)>{{ $category->name }}</option>@endforeach
            </select></div>
            <div class="field"><label for="admin_listing_kind">Rodzaj</label><select id="admin_listing_kind" name="kind"><option value="">Wszystkie</option>
                @foreach(config('listings.types') as $value=>$label)<option value="{{ $value }}" @selected(($filters['kind'] ?? '') === $value)>{{ $label }}</option>@endforeach
            </select></div>
            <div class="field"><label for="admin_listing_sort">Sortowanie</label><select id="admin_listing_sort" name="sort">
                @foreach(['new'=>'Najnowsze','old'=>'Najstarsze','expires'=>'Termin wygaśnięcia'] as $value=>$label)<option value="{{ $value }}" @selected(($filters['sort'] ?? 'new') === $value)>{{ $label }}</option>@endforeach
            </select></div>
            <x-ui.button type="submit">Filtruj</x-ui.button>
        </form>
        @if($items->isEmpty())
            <x-ui.empty title="Brak pasujących ogłoszeń" description="Zmodyfikuj filtry lub wróć do wszystkich ogłoszeń." />
        @else
            @can('listings.review')
                <form id="admin-listing-bulk" class="listing-bulk" action="{{ route('admin.listings.bulk') }}" method="post">
                    @csrf
                    <x-ui.field name="reason" label="Powód zbiorczego wstrzymania" required minlength="8" maxlength="500" />
                    <label class="operation-confirm"><input type="checkbox" name="confirm" value="1" required> Potwierdzam.</label>
                    <x-ui.button type="submit" secondary>Wstrzymaj zaznaczone</x-ui.button>
                </form>
            @endcan
            <div class="table-scroll" tabindex="0" role="region" aria-label="Wyniki ogłoszeń">
                <table class="users-table">
                    <caption>Wyniki wyszukiwania</caption>
                    <thead><tr>@can('listings.review')<th scope="col">Wybór</th>@endcan<th scope="col">Ogłoszenie</th><th scope="col">Właściciel</th><th scope="col">Status</th><th scope="col">Cena lub warunki</th></tr></thead>
                    <tbody>
                        @foreach($items as $item)
                            @php($listingData=$item->working())
                            <tr>
                                @can('listings.review')
                                    <td><input type="checkbox" form="admin-listing-bulk" name="listing_ids[]" value="{{ $item->public_id }}" aria-label="Zaznacz {{ $listingData['title'] ?? 'szkic' }}" @disabled(!in_array($item->status,[...\App\Modules\Listings\Listing::ACTIVE,'approved'],true))></td>
                                @endcan
                                <th scope="row"><a class="text-link" href="{{ route('admin.listings.show',$item->public_id) }}">{{ $listingData['title'] ?? 'Nowe ogłoszenie' }}</a><small>{{ $item->category?->name }}</small></th>
                                <td>{{ $item->owner?->name }}</td><td><span class="status-tag">{{ \App\Modules\Listings\Listing::STATUSES[$item->status] }}</span></td>
                                <td>{{ \App\Modules\Listings\ListingPrice::label($listingData['price_mode'] ?? 'fixed', $listingData['price_grosze'] ?? null, $listingData['price_to_grosze'] ?? null) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $items->links('components.ui.pagination') }}
        @endif
    </section>
</x-layouts.admin>
