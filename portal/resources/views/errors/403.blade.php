<x-layouts.public title="Dostęp ograniczony">
    <div class="wrap page error-page"><p class="error-code">403</p><h1>Dostęp ograniczony</h1><p>Ta część portalu wymaga odpowiednich uprawnień.</p>
        <x-ui.button :href="rtrim(route('home'), '/').'/'">Wróć do portalu</x-ui.button>
    </div>
</x-layouts.public>
