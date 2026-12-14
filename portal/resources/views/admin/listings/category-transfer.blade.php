<x-layouts.admin title="Podgląd przeniesienia ogłoszeń">
    <div class="admin-actions">
        <x-ui.button :href="route('admin.listings.index')" secondary>Wróć do ogłoszeń</x-ui.button>
        <x-ui.button :href="route('admin.listings.category.export', $plan->public_id)" secondary>Pobierz raport CSV</x-ui.button>
    </div>
    <section class="panel account-panel">
        <h2>Kategoria docelowa · {{ $destination->name }}</h2>
        <p>{{ $plan->reason }}</p>
        <p>Adres szczegółów oparty na identyfikatorze i tytule będzie ten sam. Po zatwierdzeniu przeniesienia wyszukiwarka otrzyma nową kategorię, a zmieniona treść wymaga osobnej kwalifikacji AdSense.</p>
        @if($mapping)
            <ul>@foreach($mapping as $target => $source)<li>{{ $source }} → {{ $target }}</li>@endforeach</ul>
        @endif
        <dl class="stats">
            @foreach(['pending' => 'Oczekujące', 'success' => 'Zapisane', 'skipped' => 'Pominięte', 'failed' => 'Nieudane'] as $status => $label)
                <div><dt>{{ $label }}</dt><dd>{{ $counts[$status] ?? 0 }}</dd></div>
            @endforeach
        </dl>
        @if(($counts['pending'] ?? 0) > 0 && $plan->expires_at > now()->format('Y-m-d H:i:s.u'))
            <form method="post" class="account-form" action="{{ route('admin.listings.category.run', $plan->public_id) }}">
                @csrf
                <label><input type="checkbox" name="confirm" value="1" required> Potwierdzam przeniesienie zakwalifikowanych ofert</label>
                <x-ui.button type="submit">{{ $plan->confirmed_at ? 'Przetwórz następną partię' : 'Wykonaj pierwszą partię' }}</x-ui.button>
            </form>
        @elseif(($counts['pending'] ?? 0) > 0)
            <p>Podgląd wygasł. Przygotuj nową operację dla oczekujących ofert.</p>
        @endif
        <div class="table-scroll" tabindex="0" role="region" aria-label="Wynik przeniesienia">
            <table class="users-table">
                <thead><tr><th scope="col">Ogłoszenie</th><th scope="col">Stan</th><th scope="col">Wynik</th></tr></thead>
                <tbody>
                    @foreach($rows as $row)
                        <tr><th scope="row">
                            @if($row->title !== null)<a href="{{ route('admin.listings.show', $row->listing_key) }}">{{ $row->title ?: $row->listing_key }}</a>
                            @else {{ $row->listing_key }} @endif
                        </th><td>{{ ['pending' => 'Oczekujące', 'success' => 'Zapisane', 'skipped' => 'Pominięte', 'failed' => 'Nieudane'][$row->status] }}</td>
                        <td>{{ $row->result }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $rows->links('components.ui.pagination') }}
    </section>
</x-layouts.admin>
