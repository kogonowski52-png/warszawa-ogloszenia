<form class="upload-area" method="post" action="{{ route($routePrefix.'image.upload', $listing->public_id) }}" enctype="multipart/form-data" data-listing-upload>
    @csrf
    <x-ui.field name="image" type="file" label="Dodaj zdjęcia JPG, PNG lub WebP" accept="image/jpeg,image/png,image/webp" multiple required />
    <p class="meta">Możesz przeciągnąć pliki lub wybrać je z telefonu. {{ count($images) }} z {{ $policy['photos'] }} zdjęć. Maks. {{ config('listings.media.file_kib') }} KB na plik.</p>
    <div data-upload-progress hidden><progress value="0" max="100" aria-label="Postęp przesyłania"></progress></div>
    <p data-upload-feedback role="status"></p>
    <x-ui.button type="submit">Prześlij zdjęcia</x-ui.button>
</form>
@if(count($images))
    <form id="listing-image-order" method="post" action="{{ route($routePrefix.'image.reorder', $listing->public_id) }}">
        @csrf @method('PUT')
    </form>
    <ol class="media-grid" data-media-grid>
        @foreach($images as $image)
            <li class="media-tile" data-media-tile draggable="true">
                <img src="{{ $image->url($listing, public: false) }}" loading="lazy" width="220" height="155" alt="Zdjęcie {{ $loop->iteration }}">
                <input type="hidden" name="order[]" value="{{ $image->id }}" form="listing-image-order">
                <div class="media-tile-actions">
                    @if($listing->cover_image_id === $image->id)<span class="status-tag">Główne</span>@endif
                    <button class="btn secondary" type="button" data-move="up" aria-label="Przesuń zdjęcie {{ $loop->iteration }} wcześniej">↑</button>
                    <button class="btn secondary" type="button" data-move="down" aria-label="Przesuń zdjęcie {{ $loop->iteration }} później">↓</button>
                </div>
                <form class="media-tile-actions" method="post" action="{{ route($routePrefix.'image.change', [$listing->public_id, $image->id]) }}">
                    @csrf
                    @if($listing->cover_image_id !== $image->id)<button class="btn secondary" name="action" value="cover">Ustaw jako główne</button>@endif
                    <button class="btn secondary" name="action" value="rotate">Obróć</button>
                    <button class="btn secondary danger" name="action" value="remove">Usuń zdjęcie</button>
                </form>
            </li>
        @endforeach
    </ol>
    <p class="draft-feedback" data-media-order-feedback role="status"></p>
    <x-ui.button type="submit" form="listing-image-order" secondary>Zapisz kolejność</x-ui.button>
@endif
