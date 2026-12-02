<x-layouts.public title="Wystąpił błąd">
    <div class="wrap page error-page"><p class="error-code">500</p><h1>Wystąpił błąd</h1><p>Spróbuj ponownie za chwilę.</p>
        <x-ui.button :href="rtrim(route('home'), '/').'/'">Wróć do portalu</x-ui.button>
    </div>
</x-layouts.public>
