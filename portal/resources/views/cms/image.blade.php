@if($picture)
    @php
        $imageRoute = fn ($size) => $preview
            ? route('admin.cms.preview.media',[$article->public_id,$article->version,$picture->public_id,$size])
            : route('cms.media',[$picture->public_id,$size]);
    @endphp
    <figure @class(['cms-figure','cms-figure-cover'=>!empty($leadImage)])>
        <img src="{{ $imageRoute(760) }}" srcset="{{ $imageRoute(320) }} 320w, {{ $imageRoute(760) }} 760w, {{ $imageRoute(1600) }} 1600w" sizes="(max-width: 820px) 96vw, 860px"
            alt="{{ $picture->alt_text }}" width="{{ $picture->width }}" height="{{ $picture->height }}" loading="{{ !empty($leadImage) ? 'eager' : 'lazy' }}" @if(!empty($leadImage)) fetchpriority="high" @endif>
        @if($picture->caption || $picture->credit)
            <figcaption>{{ $picture->caption }} @if($picture->credit)<span>{{ $picture->credit }}</span>@endif</figcaption>
        @endif
    </figure>
@endif
