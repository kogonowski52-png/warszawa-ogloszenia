<x-layouts.public title="Sesja wygasła">
    <div class="wrap page error-page"><p class="error-code">419</p><h1>Sesja wygasła</h1><p>Otwórz ponownie stronę i spróbuj jeszcze raz.</p>
        <x-ui.button :href="rtrim(route('home'), '/').'/'">Wróć do portalu</x-ui.button>
    </div>
</x-layouts.public>
