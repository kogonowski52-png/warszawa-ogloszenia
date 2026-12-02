<x-identity.shell title="Odzyskaj dostęp" intro="Wyślemy instrukcję ustawienia hasła, jeśli adres może posłużyć do odzyskania konta.">
    <form class="account-form" method="post" action="{{ route('password.request.submit') }}" data-account-form>
        @csrf
        <x-ui.field name="email" label="Adres e-mail" type="email" autocomplete="email" required maxlength="254" />
        <x-ui.button type="submit">Wyślij instrukcję</x-ui.button>
    </form>
    <p class="form-links"><a href="{{ route('login') }}">Wróć do logowania</a></p>
</x-identity.shell>
