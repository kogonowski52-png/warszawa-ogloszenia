<article class="cms-card">
    <a href="{{ \App\Modules\Cms\CmsRead::url($item) }}" class="cms-card-link">
        @if($item->cover)
            <img class="cms-card-image" src="{{ route('cms.media',[$item->cover,760]) }}" srcset="{{ route('cms.media',[$item->cover,320]) }} 320w, {{ route('cms.media',[$item->cover,760]) }} 760w{{ !empty($main) ? ', '.route('cms.media',[$item->cover,1600]).' 1600w' : '' }}" sizes="(max-width: 760px) 90vw, {{ !empty($main) ? '56vw' : '35vw' }}" alt="{{ $item->cover_alt }}" width="{{ $item->cover_width }}" height="{{ $item->cover_height }}" loading="{{ !empty($main) ? 'eager' : 'lazy' }}" @if(!empty($main)) fetchpriority="high" @endif>
        @endif
        <div class="cms-card-content">
            <div class="cms-meta">
                @if($item->type === 'sponsored')<strong class="cms-mark">Materiał reklamowy</strong>
                @else<span>{{ $item->category ?? \App\Modules\Cms\Cms::TYPES[$item->type][0] }}</span>@endif
                @if($item->is_demo)<span class="cms-mark">Materiał demonstracyjny</span>@endif
                @if($item->event_starts)<span>{{ \App\Modules\Advertising\Ads::warsaw($item->event_starts) }}</span>
                @else<time datetime="{{ substr($item->first_published_at,0,10) }}">{{ \App\Modules\Advertising\Ads::warsaw($item->first_published_at,'d.m.Y') }}</time>@endif
                @if($item->event_state)<span class="cms-mark">{{ \App\Modules\Cms\CmsRead::eventLabel($item) }}</span>@endif
            </div>
            <h{{ $level ?? 3 }}>{{ $item->title }}</h{{ $level ?? 3 }}>
            @if(!empty($item->summary))<p>{{ $item->summary }}</p>@endif
        </div>
    </a>
</article>
