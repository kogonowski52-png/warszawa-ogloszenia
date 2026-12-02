<x-identity.shell title="Skonfiguruj weryfikację dwuetapową" intro="Zeskanuj kod QR w aplikacji uwierzytelniającej i wpisz wygenerowany kod.">
    <img class="factor-qr" src="{{ $qr }}" width="210" height="210" alt="Kod QR do konfiguracji aplikacji uwierzytelniającej">
    <details class="factor-manual"><summary>Wprowadź klucz ręcznie</summary><code>{{ $secret }}</code></details>
    <form class="account-form" method="post" action="{{ $action }}" data-account-form>
        @csrf
        <x-ui.field name="code" label="Kod sześciocyfrowy" autocomplete="one-time-code" inputmode="numeric" pattern="[0-9]{6}" minlength="6" maxlength="6" required />
        <x-ui.button type="submit">Włącz weryfikację dwuetapową</x-ui.button>
    </form>
</x-identity.shell>
