<x-identity.shell title="Pomoc i kontakt" intro="Opisz sprawę. Odpowiedź znajdziesz w korespondencji zgłoszenia.">
    @if($rows)
        <h2>Moje zgłoszenia</h2>
        <ul class="admin-rows">
            @forelse($rows as $ticket)
                <li><a href="{{ route('support.show', $ticket->public_id) }}">{{ $ticket->subject }}</a>
                    <span>{{ \App\Modules\Support\Tickets::STATES[$ticket->state] }}</span></li>
            @empty
                <li>Nie masz jeszcze zgłoszeń.</li>
            @endforelse
        </ul>
        {{ $rows->links('components.ui.pagination') }}
    @endif
    <form method="post" class="account-form" action="{{ route('support.create') }}" enctype="multipart/form-data">
        @csrf
        @unless($owner)
            <x-ui.field name="email" label="Adres e-mail" type="email" autocomplete="email" required maxlength="254"
                hint="Wyślemy jednorazowy link do potwierdzenia zgłoszenia." />
        @endunless
        <x-ui.field name="subject" label="Temat" required minlength="6" maxlength="140" />
        <label>Kategoria <select name="category" required>
            @foreach(\App\Modules\Support\Tickets::CATEGORIES as $value => $label)
                <option value="{{ $value }}" @selected(old('category') === $value)>{{ $label }}</option>
            @endforeach
        </select></label>
        <x-ui.field name="body" label="Opis" type="textarea" required minlength="12" maxlength="5000" rows="7"
            hint="Pomiń hasła, pełne dane kart i kody bezpieczeństwa." />
        @if($owner)
            <label>Powiązany rekord <select name="related_type">
                <option value="">Bez powiązania</option>
                @foreach(\App\Modules\Support\Tickets::REFERENCES as $value => $label)
                    <option value="{{ $value }}" @selected(old('related_type') === $value)>{{ $label }}</option>
                @endforeach
            </select></label>
            <x-ui.field name="related_key" label="Identyfikator rekordu (ULID)" maxlength="26" />
            @include('support.image')
        @endif
        <div hidden><label>Strona internetowa <input name="website" tabindex="-1" autocomplete="off"></label></div>
        <x-ui.button type="submit">Wyślij zgłoszenie</x-ui.button>
    </form>
</x-identity.shell>
