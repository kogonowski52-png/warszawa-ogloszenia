<x-layouts.public title="Centrum prywatności" noindex>
    <div class="wrap page privacy-page">
        <header class="page-hero">
            <h1>Centrum prywatności</h1>
            <p>Zdecyduj, które opcjonalne technologie mogą działać w tej przeglądarce.</p>
        </header>
        <x-ui.form-feedback />
        @if(session('privacy.changed'))<span data-privacy-changed hidden></span>@endif
        <section class="panel" aria-labelledby="prefs-title">
            <h2 id="prefs-title">Twoje preferencje</h2>
            <form method="post" action="{{ route('privacy.save') }}" class="account-form">
                @csrf
                <p>Sesja, zabezpieczenie formularzy i zapis Twojego wyboru są niezbędne do działania ustawień. Preferencje zapisujemy na 180 dni.</p>
                <fieldset class="privacy-options">
                    <legend>Opcjonalne zastosowania</legend>
                    <label><input type="checkbox" name="measurement" value="1" @checked($choices['measurement'])> Pomiar własnych kampanii portalu</label>
                    <label><input type="checkbox" name="ads" value="1" @checked($choices['ads'])> Reklamy Google po uzyskaniu zgody w CMP</label>
                    <label><input type="checkbox" name="analytics" value="1" @checked($choices['analytics'])> Analityka witryny, gdy zostanie uruchomiona</label>
                </fieldset>
                <div class="wizard-actions">
                    <x-ui.button type="submit" name="choice" value="save">Zapisz wybór</x-ui.button>
                    <x-ui.button type="submit" name="choice" value="reject" secondary>Odrzuć opcjonalne</x-ui.button>
                </div>
            </form>
        </section>
        <section class="panel" aria-labelledby="google-privacy">
            <h2 id="google-privacy">Zgody dostawców reklam</h2>
            <p>Możesz zmienić wybór w każdej chwili. Zapis preferencji portalu pozwala otworzyć ustawienia dostawcy. Emisja Google wymaga również zgody w certyfikowanej platformie zarządzania zgodami.</p>
            @if($cmp)
                <div data-cmp-script="{{ $cmp }}">
                    @if(str_starts_with($cmp, 'https://fundingchoicesmessages.google.com/'))
                        <x-ui.button type="button" data-cmp-open secondary>Zarządzaj zgodami Google</x-ui.button>
                    @endif
                    <p data-cmp-status role="status"></p>
                </div>
            @else
                <p>Ustawienia dostawcy reklam są obecnie niedostępne.</p>
            @endif
            @if(config('accounts.legal.privacy.url'))
                <p><a href="{{ config('accounts.legal.privacy.url') }}">Polityka prywatności</a></p>
            @endif
        </section>
    </div>
</x-layouts.public>
