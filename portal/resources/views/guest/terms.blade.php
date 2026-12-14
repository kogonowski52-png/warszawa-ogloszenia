<x-layouts.account title="Zasady publikacji bez konta" focus-mode>
    <section class="panel account-panel">
        <p>Wersja {{ \App\Modules\GuestPublications\GuestSettings::TERMS }}</p>
        <h2>Publikacja i moderacja</h2>
        <p>Podaj prawdziwe informacje i korzystaj ze zdjęć, do których masz prawa. Zweryfikuj adres e-mail i prześlij treść do moderacji. Po akceptacji sprawdź status w panelu publikacji. Płatne kategorie i promowanie podlegają cennikowi.</p>
        <h2>Dane kontaktowe</h2>
        <p>Portal używa e-maila do potwierdzenia własności, zabezpieczenia dostępu i powiadomień. Publiczna wizytówka pokazuje podaną nazwę kontaktową i numer tylko w wybranym zakresie. Nie wpisuj prywatnych danych w treść opisu.</p>
        <h2>Dostęp, sprostowanie i usunięcie danych</h2>
        <p>Wycofaj publikację w prywatnym panelu. Możesz także skontaktować się z obsługą. Dokumentacja rozliczeń podlega ustawowym zasadom przechowywania.</p>
        <div class="wizard-actions">
            <a class="text-link" href="{{ route('privacy.center') }}">Centrum prywatności</a>
            <a class="text-link" href="{{ route('support.index') }}">Skontaktuj się z obsługą</a>
        </div>
    </section>
</x-layouts.account>
