@php($title = ['aktywacja' => 'Aktywuj konto', 'odzyskanie' => 'Ustaw nowe hasło', 'zmiana-email' => 'Potwierdź nowy adres'][$purpose])
<x-identity.shell :title="$title" intro="Użyj kodu z otrzymanej wiadomości.">
    <form class="account-form" method="post" action="{{ route('tokens.consume', ['purpose' => $purpose, 'publicId' => $publicId]) }}" data-account-form>
        @csrf
        <x-ui.field name="token" label="Kod z wiadomości" type="password" autocomplete="off" required minlength="48" maxlength="48" data-email-token />
        @if($purpose === 'odzyskanie')<x-identity.password />@endif
        <x-ui.button type="submit">{{ $title }}</x-ui.button>
    </form>
    @if($purpose !== 'zmiana-email')
        <p class="form-links"><a href="{{ route($purpose === 'aktywacja' ? 'email.notice' : 'password.request') }}">Zamów nową wiadomość</a></p>
    @endif
</x-identity.shell>
