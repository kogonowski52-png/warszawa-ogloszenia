<x-identity.shell title="Dostęp do zgłoszenia" :intro="\App\Modules\Support\Tickets::number($ticket)">
    <form method="post" class="account-form" action="{{ route('support.confirm', $ticket) }}" data-account-form>
        @csrf
        <x-ui.field name="token" label="Kod z wiadomości" type="password" autocomplete="off" required minlength="48" maxlength="48" data-email-token />
        <x-ui.button type="submit">Otwórz zgłoszenie</x-ui.button>
    </form>
    <h2>Zamów nowy link</h2>
    <form method="post" class="account-form" action="{{ route('support.resend', $ticket) }}">
        @csrf
        <x-ui.field name="email" label="Adres e-mail zgłoszenia" type="email" autocomplete="email" required maxlength="254" />
        <x-ui.button type="submit" secondary>Wyślij link</x-ui.button>
    </form>
</x-identity.shell>
