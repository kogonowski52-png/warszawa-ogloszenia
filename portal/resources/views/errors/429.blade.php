<x-layouts.public title="Zbyt wiele żądań">
    <div class="wrap page error-page"><p class="error-code">429</p><h1>Zbyt wiele żądań</h1><p>Odczekaj chwilę przed kolejną próbą.</p>
        <x-ui.button :href="rtrim(route('home'), '/').'/'">Wróć do portalu</x-ui.button>
    </div>
</x-layouts.public>
