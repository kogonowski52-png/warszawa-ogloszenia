<x-layouts.admin title="Podgląd operacji zbiorczej">
    <section class="panel">
        <h2>{{ \App\Modules\Listings\ListingModerationController::BULK_ACTIONS[$data['action']] }} · {{ $items->count() }} ogłoszeń</h2>
        <p>{{ $data['reason'] }}</p>
        <ul class="admin-rows">
            @foreach($items as $item)
                <li><a class="text-link" href="{{ route('admin.listings.show', $item->public_id) }}">{{ $item->working()['title'] ?? $item->public_id }}</a>
                    <span>{{ \App\Modules\Listings\Listing::STATUSES[$item->status] }}</span></li>
            @endforeach
        </ul>
        <p>Portal sprawdzi stan i uprawnienia jeszcze raz przy zatwierdzeniu. Podgląd jest ważny 10 minut.</p>
        <form class="account-form" method="post" action="{{ route('admin.listings.bulk') }}">
            @csrf
            <input type="hidden" name="approval" value="{{ $approval }}">
            <label><input type="checkbox" name="confirm" value="1" required> Zatwierdzam powyższą operację.</label>
            <div class="admin-actions">
                <x-ui.button type="submit">Wykonaj operację</x-ui.button>
                <x-ui.button :href="route('admin.listings.index')" secondary>Wróć do listy</x-ui.button>
            </div>
        </form>
    </section>
</x-layouts.admin>
