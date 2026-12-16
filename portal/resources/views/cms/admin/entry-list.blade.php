<ul class="cms-records">
    @forelse($items as $item)
        <li><a href="{{ route('admin.cms.edit',$item->public_id) }}">{{ $item->draft_title }}</a>
            <small>{{ \App\Modules\Cms\Cms::TYPES[$item->type][0] }} · {{ \App\Modules\Cms\Cms::STATES[$item->state] }} @if($item->scheduled_at) · {{ \App\Modules\Advertising\Ads::warsaw($item->scheduled_at) }} @endif</small>
        </li>
    @empty<li>Brak materiałów pasujących do kryteriów.</li>@endforelse
</ul>
