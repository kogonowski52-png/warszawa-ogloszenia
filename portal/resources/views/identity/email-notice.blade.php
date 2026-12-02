<x-identity.shell title="Potwierdź adres e-mail" intro="Otwórz wiadomość aktywacyjną. Jeśli link wygasł, zamów nową wiadomość.">
    <x-identity.recovery-codes />
    <form class="account-form" method="post" action="{{ route('email.resend') }}" data-account-form>
        @csrf
        <x-ui.field name="email" type="email" label="Adres e-mail" :value="auth()->user()?->email ?? ''" autocomplete="email" required maxlength="254" />
        <x-ui.button type="submit">Wyślij ponownie</x-ui.button>
    </form>
    @auth
    <form class="form-links" method="post" action="{{ route('logout') }}">@csrf <x-ui.button type="submit" secondary>Wyloguj się</x-ui.button></form>
    @else
    <p class="form-links"><a href="{{ route('login') }}">Wróć do logowania</a></p>
    @endauth
</x-identity.shell>
