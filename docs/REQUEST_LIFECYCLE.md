# Cykl życia zlecenia

| Stan | Zdarzenie przejścia |
|---|---|
| Szkic | Utworzenie po POST lub poprawa pierwszego zgłoszenia |
| Moderacja, poprawa, odrzucenie | Zgłoszenie kompletnej rewizji i decyzja moderatora |
| Aktywne | Pierwsze zatwierdzenie lub ponowne otwarcie przez klienta |
| Wstrzymane, zamknięte dla ofert | Akcja właściciela lub wstrzymanie przez moderatora |
| Wybrany wykonawca | Potwierdzenie konkretnej wersji oferty |
| W realizacji | Firma potwierdza gotowość przed upływem trzech dni |
| Zgłoszone jako wykonane | Firma sygnalizuje zakończenie prac |
| Potwierdzone | Klient świadomie potwierdza pracę |
| Anulowane, wygasłe, archiwalne | Operacja klienta albo zadanie harmonogramu |

`draft_version` rośnie po zmianie treści lub zdjęć. `review_state` pozwala publikacji zachować swoją poprzednią zatwierdzoną rewizję do kolejnej decyzji. Zmiany wstecznego identyfikatora lub wybór po nowszej rewizji zwracają konflikt HTTP 409.

Aktywne zlecenie domyślnie przyjmuje oferty przez 21 dni. Czas ustala administrator. Zapytania publiczne uwzględniają termin także pomiędzy uruchomieniami harmonogramu. Archiwizacja wycofuje udostępnione kontakty. Wstrzymane zlecenie jest niedostępne publicznie.
