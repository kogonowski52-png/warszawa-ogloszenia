<x-layouts.admin title="Moderacja rozmów gości">
    <section class="panel account-panel">
        @isset($thread)
            <h2>Zgłoszony wątek</h2>
            <ol class="check-list">
                @foreach($messages as $message)
                    <li>{{ $message->side === 'publisher' ? 'Autor publikacji' : 'Rozmówca' }}
                        <p class="description">{{ \Illuminate\Support\Facades\Crypt::decryptString($message->body_cipher) }}</p>
                    </li>
                @endforeach
            </ol>
            @if($thread->reviewed_at === null)
                <form class="account-form" method="post" action="{{ route('admin.guests.resolve',$thread->public_id) }}">
                    @csrf
                    <x-ui.field name="reason" label="Uzasadnienie decyzji" type="textarea" minlength="5" maxlength="500" required />
                    <div class="wizard-actions">
                        <x-ui.button type="submit" name="action" value="open" secondary>Przywróć rozmowę</x-ui.button>
                        <x-ui.button type="submit" name="action" value="closed">Zamknij rozmowę</x-ui.button>
                    </div>
                </form>
            @endif
        @else
            <h2>Zgłoszenia do rozpatrzenia</h2>
            <ul class="admin-rows">
                @forelse($threads as $thread)
                    <li><a href="{{ route('admin.guests.review', $thread->public_id) }}">{{ $thread->public_id }}</a></li>
                @empty
                    <li>Brak otwartych zgłoszeń.</li>
                @endforelse
            </ul>
            {{ $threads->links() }}
        @endisset
    </section>
</x-layouts.admin>
