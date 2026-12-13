<x-identity.shell title="Zaloguj się" :intro="'Otwórz swoje konto w '.$installation->name.'.'">
    <form class="account-form" method="post" action="{{ route('login.attempt') }}" data-account-form>
        @csrf
        <x-ui.field name="email" label="Adres e-mail" type="email" autocomplete="username" required maxlength="254" />
        <x-ui.field name="password" label="Hasło" type="password" autocomplete="current-password" required />
        <div class="form-links"><label><input type="checkbox" name="remember" value="1" @checked(old('remember'))> Zapamiętaj mnie</label><a href="{{ route('password.request') }}">Nie pamiętam hasła</a></div>
        <x-ui.button type="submit">Zaloguj się</x-ui.button>
    </form>
    @if(\App\Modules\Identity\GoogleController::enabled())
        <form class="account-form" method="post" action="{{ route('google.start') }}" data-account-form>@csrf <x-ui.button type="submit" secondary>Kontynuuj z Google</x-ui.button></form>
    @endif
    @if(\App\Modules\Identity\Registration::available())
        <p class="form-links">Pierwsza wizyta? <a href="{{ route('register') }}">Utwórz konto</a></p>
    @endif
</x-identity.shell>
