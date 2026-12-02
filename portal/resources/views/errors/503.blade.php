<x-layouts.public title="Przerwa techniczna">
    <div class="wrap page error-page"><p class="error-code">503</p><h1>Przerwa techniczna</h1><p>Portal będzie dostępny po zakończeniu prac.</p>
        <x-ui.button :href="rtrim(route('home'), '/').'/'">Wróć do portalu</x-ui.button>
    </div>
</x-layouts.public>
