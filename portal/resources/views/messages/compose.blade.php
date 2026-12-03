<x-layouts.public title="Napisz wiadomość" noindex>
    <div class="wrap page">
        <x-ui.breadcrumb label="Rozpocznij rozmowę" />
        <h1>Napisz wiadomość</h1>
        <section class="panel message-compose">
            <h2>{{ $listing->title }}</h2>
            <p class="meta">{{ $listing->priceLabel() }} · {{ $listing->location?->name }}</p>
            <form method="post" action="{{ route('messages.start',$listing->public_id) }}" class="wizard-actions">
                @csrf <x-ui.button type="submit"><x-ui.icon name="chat" /> Rozpocznij rozmowę</x-ui.button>
                <x-ui.button :href="$listing->url()" secondary>Wróć do ogłoszenia</x-ui.button>
            </form>
        </section>
    </div>
</x-layouts.public>
