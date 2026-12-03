@if(count($photos))
    <div class="company-photo-grid" data-company-gallery>
        @foreach($photos as $photo)
            @php($label = ['main'=>'Zdjęcie główne','before'=>'Przed realizacją','after'=>'Po realizacji','other'=>'Zdjęcie'] [$photo->public_label ?? 'other'])
            <figure><a href="{{ route('companies.image',[$site->public_id,$photo->public_id,'podglad']) }}" data-company-photo
                    aria-label="{{ $label }} · otwórz zdjęcie {{ $loop->iteration }}">
                    <img src="{{ route('companies.image',[$site->public_id,$photo->public_id,'miniatura']) }}" alt="{{ $label }}" width="240" height="156" loading="lazy">
                </a>
                @if(in_array($photo->public_label,['before','after'],true))<figcaption>{{ $label }}</figcaption>@endif
            </figure>
        @endforeach
    </div>
@endif
