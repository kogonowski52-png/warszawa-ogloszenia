<h2>Korespondencja</h2>
<p>{{ \App\Modules\Support\Tickets::number($row->public_id) }} · {{ \App\Modules\Support\Tickets::CATEGORIES[$row->category] }} ·
    {{ \App\Modules\Support\Tickets::STATES[$row->state] }}</p>
<ul class="admin-rows">
    @foreach($posts as $post)
        <li>
            <strong>{{ ['customer' => 'Zgłaszający', 'reply' => 'Obsługa', 'note' => 'Notatka wewnętrzna'][$post->kind] }}</strong>
            <span>{{ \Illuminate\Support\Carbon::parse($post->created_at, 'UTC')->tz(config('portal.display_timezone'))->format('d.m.Y H:i') }}</span>
            <p class="admin-break">{!! nl2br(e($post->body)) !!}</p>
            @if($post->image_key)
                <a class="text-link" href="{{ route($staff ? 'admin.support.file' : 'support.file', [$row->public_id, $post->public_id]) }}">Pobierz załącznik</a>
            @endif
        </li>
    @endforeach
</ul>
{{ $posts->links('components.ui.pagination') }}
