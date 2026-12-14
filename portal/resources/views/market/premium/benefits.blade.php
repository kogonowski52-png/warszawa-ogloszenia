<section aria-label="Możliwości portalu" class="premium-benefits">
    @foreach([
        ['shield', 'Sprawdzone firmy', 'Weryfikacja i opinie użytkowników', 'companies.index'],
        ['bolt', 'Szybkie wyszukiwanie', 'Filtry, kategorie i mapa ofert', 'search'],
        ['pin', 'Lokalne oferty', $installation->area, 'catalog.locations'],
        ['handshake', 'Wygodne zlecenia', 'Porównaj oferty wykonawców', 'jobs.index'],
        ['chart', 'Reklama w '.$installation->cityLocative, 'Poznaj formaty i pakiety','ads.offer'],
    ] as [$icon,$label,$summary,$link])
        <a href="{{ route($link) }}"><x-ui.icon :name="$icon" :size="30" /><span><strong>{{ $label }}</strong><small>{{ $summary }}</small></span></a>
    @endforeach
</section>
