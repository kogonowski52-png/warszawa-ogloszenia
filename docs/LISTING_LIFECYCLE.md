# Cykl i zadania ogłoszeń

| Krok | Stan i decyzja |
|---|---|
| Utworzenie | Szkic prywatny z wersją edycji. |
| Wysłanie | Bieżące reguły i kompletność. Brak płatnego uprawnienia daje oczekiwanie na płatność. |
| Moderacja | Nowa rewizja trafia do kolejki. Prawo moderatora i stan są sprawdzane na serwerze. Decyzja zatwierdza, wymaga poprawy lub odrzuca z uzasadnieniem. |
| Publikacja | Stan zatwierdzony i ponowna ocena aktualnej polityki. Dozwolona automatyzacja zapisuje zatwierdzenie i publikację w jednej transakcji. |
| Aktywna | Rezerwacja, wstrzymanie, zakończenie, archiwizacja lub wygaśnięcie. Poprzedni adres ze slugiem prowadzi do publicznej wersji. |
| Edycja | Pierwsza zmiana treści lub zdjęć wstrzymuje publiczną wersję. Ponowne wysłanie tworzy rewizję i kieruje ją do moderacji. |
| Odnowienie | Zakończona, wygasła, wstrzymana lub zarchiwizowana oferta może wrócić przez pełną ocenę i historię odnowień. |
| Usunięcie | Stan usunięty zachowuje techniczne powiązania. Zdjęcia przechodzą do porządkowania. |

Każdy zapis stanu i rewizja wiążą konto, moment w UTC i kontekst operacji. Po rejestracji właściciela obowiązują blokady na rekordzie użytkownika i ogłoszenia. Zbiorcze działania używają kontroli każdego rekordu i wspólnej transakcji. [Polityka publikacji](LISTING_PRICING_POLICY.md)

## CRON na AZ.pl

Po przetestowaniu pakietu wskaż w harmonogramie prywatny `warszawa-private/bin/queue-tick.php` lub zabezpieczony skrypt `ogloszenia/cron-5min.php`. Plik publiczny wymaga CLI i odrzuca HTTP. Mechanizm nie potrzebuje stałego workera.

Prywatny przebieg używa 60-sekundowej dzierżawy bazodanowej i obrabia partie wygaśnięć, alertów, statystyk oraz plików. Orientacyjny budżet utrzymania wynosi 15 sekund, a oczekiwanie sesji MySQL na blokadę InnoDB wynosi najwyżej 3 sekundy na próbę. Powiadomienia trafiają do kolejki. Unikat ostrzeżenia wiąże ofertę z konkretną datą końca.

Z PCNTL worker podejmuje do 12 zadań w ramach 25 sekund i ma limit 8 sekund na zadanie. Bez PCNTL runner wybiera najwyżej jedno zadanie, ustawia 10 sekund czasu wykonania PHP i stosuje limit transportu SMTP. Limity operacji są potrzebne także w trybie `--once`, ponieważ limit PHP może pomijać czas oczekiwania na I/O. Sprawdź rzeczywisty czas procesu i nakładanie kolejnych przebiegów na pakiecie AZ.pl. [Profil hostingu](HOSTING_AZ_PL.md) · [Poczta](SMTP_CONFIGURATION.md)
