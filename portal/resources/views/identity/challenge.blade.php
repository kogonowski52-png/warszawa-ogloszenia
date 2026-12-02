<x-identity.shell title="Weryfikacja dwuetapowa" intro="Wpisz kod z aplikacji uwierzytelniającej lub jeden z kodów odzyskiwania.">
    <form class="account-form" method="post" action="{{ route('factor.pass') }}" data-account-form>
        @csrf
        <x-ui.field name="code" label="Kod weryfikacyjny" autocomplete="one-time-code" required maxlength="24" />
        <x-ui.button type="submit">Potwierdź logowanie</x-ui.button>
    </form>
    <p class="form-links"><a href="{{ route('login') }}">Wróć do logowania</a></p>
</x-identity.shell>
