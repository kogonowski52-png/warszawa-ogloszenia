<x-identity.shell title="Kontakt z ogłoszeniodawcą">
    <p>{{ $listing->title }}</p>
    <p class="price">{{ $phone }}</p>
    <div class="wizard-actions">
        <x-ui.button :href="$listing->url()" secondary>Wróć do oferty</x-ui.button>
        <a class="btn primary" href="tel:{{ $phone }}" data-listing-engagement="{{ route('listing.engagement',[$listing->public_id,'calls']) }}" data-token="{{ csrf_token() }}">Zadzwoń</a>
    </div>
</x-identity.shell>
