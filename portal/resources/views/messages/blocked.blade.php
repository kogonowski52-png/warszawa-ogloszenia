<x-layouts.account title="Zablokowani rozmówcy" focus-mode>
    <div class="panel account-panel"><h2>Blokady wiadomości</h2>
        @forelse($people as $person)
            <div class="notice-row"><strong>{{ $person->name }}</strong><form method="post" action="{{ route('messages.unblock',$person->public_id) }}">
                @csrf @method('DELETE') <x-ui.button type="submit" secondary>Odblokuj</x-ui.button></form></div>
        @empty<p class="meta">Lista zablokowanych rozmówców jest pusta.</p>@endforelse
        <x-ui.pagination :paginator="$people" />
        <a class="text-link" href="{{ route('messages.index') }}">Wróć do skrzynki</a>
    </div>
</x-layouts.account>
