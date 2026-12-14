<x-layouts.account title="Prywatna rozmowa o publikacji" focus-mode>
    <section class="panel account-panel">
        <ol class="check-list">
            @foreach($messages as $message)
                <li><strong>{{ $message->side === $side ? 'Ty' : 'Rozmówca' }}</strong>
                    <p class="description">{{ \Illuminate\Support\Facades\Crypt::decryptString($message->body_cipher) }}</p>
                </li>
            @endforeach
        </ol>
        @if(in_array($thread->state, ['open','pending'], true))
            <form class="account-form" method="post" action="{{ route('guest.conversation.reply', $thread->public_id) }}" data-account-form>
                @csrf
                <input type="hidden" name="key" value="{{ \Illuminate\Support\Str::uuid() }}">
                <x-ui.field name="body" label="Wiadomość" type="textarea" minlength="2" maxlength="1500" rows="5" required
                    :value="$thread->pending_cipher ? \Illuminate\Support\Facades\Crypt::decryptString($thread->pending_cipher) : ''" />
                <x-ui.button type="submit">Wyślij wiadomość</x-ui.button>
            </form>
        @else
            <p>Rozmowa jest zamknięta.</p>
        @endif
    </section>
    <div class="wizard-actions">
        <a class="text-link" href="{{ route('guest.index') }}">Moje publikacje i rozmowy</a>
        @if($thread->state === 'open' && $messages->isNotEmpty())
            <form method="post" action="{{ route('guest.conversation.report', $thread->public_id) }}">
                @csrf
                <x-ui.button type="submit" secondary>Zgłoś spam lub nadużycie</x-ui.button>
            </form>
        @endif
    </div>
</x-layouts.account>
