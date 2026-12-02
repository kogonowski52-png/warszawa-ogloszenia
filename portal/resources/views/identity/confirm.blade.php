<x-identity.shell title="Potwierdź tożsamość" intro="Potwierdzenie jest wymagane przed zmianami ustawień bezpieczeństwa.">
    @if(auth()->user()->password)
        <form class="account-form" method="post" action="{{ route('security.confirm.submit') }}" data-account-form>
            @csrf
            <x-ui.field name="password" label="Aktualne hasło" type="password" autocomplete="current-password" required maxlength="128" />
            <x-ui.button type="submit">Potwierdź hasło</x-ui.button>
        </form>
    @endif
    @if($googleLinked && \App\Modules\Identity\GoogleController::enabled())
        <form class="account-form" method="post" action="{{ route('google.confirm') }}" data-account-form>@csrf <x-ui.button type="submit" secondary>Potwierdź przez Google</x-ui.button></form>
    @endif
    <p class="form-links"><a href="{{ route('security.index') }}">Wróć do bezpieczeństwa</a></p>
</x-identity.shell>
