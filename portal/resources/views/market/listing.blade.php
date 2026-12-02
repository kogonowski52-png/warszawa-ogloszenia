<x-layouts.public :title="$listing->title" :canonical="route('listing', $listing->public_id)">
    <div class="wrap page">
        <x-ui.breadcrumb label="Szczegóły ogłoszenia" />
        <h1>{{ $listing->title }}</h1>
        <div class="detail-layout">
            <article class="panel detail-main">
                @if($listing->coverUrl())
                    <img class="detail-cover" src="{{ $listing->coverUrl() }}" alt="" width="740" height="450" decoding="async">
                @endif
                <h2>Opis ogłoszenia</h2>
                <p class="description">{{ $listing->description }}</p>
            </article>
            <aside class="panel detail-price">
                <p class="meta">{{ $listing->category->name }}</p>
                <strong class="price">{{ $listing->priceLabel() }}</strong>
                <p><x-ui.icon name="pin" :size="17" /> {{ $listing->location->name }}</p>
                <p class="meta">Dodano {{ $listing->published_at->setTimezone(config('portal.display_timezone'))->locale('pl')->isoFormat('D MMM YYYY') }}</p>
                @if($listing->owner?->email_verified_at && $listing->owner->profile?->is_public)
                    <p><a class="text-link" href="{{ route('profile.public', $listing->owner->public_id) }}">Profil ogłoszeniodawcy</a></p>
                @endif
                <a class="text-link" href="{{ route('search', ['kategoria' => $listing->category->slug]) }}">Inne ogłoszenia w kategorii <x-ui.icon name="arrow" :size="15" /></a>
            </aside>
        </div>
    </div>
</x-layouts.public>
