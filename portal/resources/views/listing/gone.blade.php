<x-layouts.public title="Ogłoszenie zakończone">
    <section class="wrap page error-page"><h1>Ogłoszenie jest zakończone</h1><p>Sprawdź aktualne oferty w {{ $installation->locativeArea }}.</p><x-ui.button :href="route('search')">Przeglądaj ogłoszenia</x-ui.button></section>
</x-layouts.public>
