<x-identity.shell :title="$row->subject">
    <p><a class="text-link" href="{{ route('support.index') }}">Centrum pomocy</a></p>
    @include('support.posts')
    @unless(in_array($row->state, ['resolved', 'closed'], true))
        <form class="account-form" method="post" action="{{ route('support.reply', $row->public_id) }}" enctype="multipart/form-data">
            @csrf
            <x-ui.field name="body" label="Odpowiedź" type="textarea" rows="5" required maxlength="5000" />
            @include('support.image')
            <x-ui.button type="submit">Wyślij odpowiedź</x-ui.button>
        </form>
    @endunless
    <form method="post" action="{{ route('support.transition', $row->public_id) }}" class="admin-actions">
        @csrf
        @if(in_array($row->state, ['closed', 'resolved'], true))
            <x-ui.button type="submit" name="action" value="reopen" secondary>Otwórz ponownie</x-ui.button>
        @else
            <x-ui.button type="submit" name="action" value="close" secondary>Zamknij sprawę</x-ui.button>
        @endif
    </form>
    <details>
        <summary>Historia statusów</summary>
        <ul>
            @foreach($history as $event)
                <li>{{ \App\Modules\Support\Tickets::STATES[$event->state] }} · {{ \Illuminate\Support\Carbon::parse($event->occurred_at, 'UTC')->tz(config('portal.display_timezone'))->format('d.m.Y H:i') }}</li>
            @endforeach
        </ul>
    </details>
</x-identity.shell>
