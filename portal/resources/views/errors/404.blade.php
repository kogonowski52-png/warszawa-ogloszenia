<x-layouts.public title="Nie znaleziono strony">
    <div class="wrap page error-page"><p class="error-code">404</p><h1>Nie znaleziono strony</h1><p>Sprawdź adres lub wróć do wyszukiwania ogłoszeń.</p>
        <x-ui.button :href="rtrim(route('home'), '/').'/'">Wróć do portalu</x-ui.button>
    </div>
</x-layouts.public>
