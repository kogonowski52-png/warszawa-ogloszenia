# Audyt techniczny Etapu 12 · system reklamowy

## Zakres i kryteria

| Obszar | Implementacja |
| --- | --- |
| Inwentarz | 20 miejsc w widokach publicznych, dwa wyłączone kontrakty CMS, osiem formatów i przełączniki administracyjne |
| Kampanie | Szkice, autosave z rewizją, podgląd, prywatne WebP, odrębne akceptacje kampanii i wersji |
| Sprzedaż | Czas, pakiet, CPM, wyłączność i rotacja z istniejącym systemem zamówień |
| Pojemność | Transakcje MySQL, blokady powierzchni w stałej kolejności, ograniczony TTL, obsługa późnej płatności |
| Emisja | Kontekst i wykluczenia, urządzenie, czas warszawski, limity dzienne i łączne, waga, uzupełnienie kampanią własną |
| Dane | Osobny rejestr reklamy, dzienne raporty i wersjonowana odbudowa agregatów Etapu 11 |
| Dostęp | Uprawnienia kont i zespołów, oddzielone finanse, administracja z 2FA i świeżą autoryzacją |

## Wyniki, artefakty i kontrola wizualna

Kontrole paczki, aktualizacji MySQL 8.0 i 8.4, Playwright, testy PHP i benchmark są wykonywane w przebiegu projektu. Ostateczne wyniki należy powiązać z zatwierdzonym SHA przebiegu CI. Galeria obejmuje publiczne i prywatne widoki z kontrolowanego Apache w /ogloszenia/, z szerokościami od 320 do 1920 pikseli. [Testy](TESTING.md) [Benchmark](AD_BENCHMARK.md)

## Ustalenia do odbioru

Wspólna pojemność miejsca obejmuje wszystkie jego konteksty i urządzenia. Zamówienia spóźnione wchodzą do finansowego wyjaśnienia. integracja pakietów reklamowych z abonamentem, zewnętrzny AdSense, CPC oraz dodatkowe zaawansowane reguły nieważnego ruchu pozostają do dalszej decyzji. CMS ma zarezerwowane klucze. Zakup komercyjny jest wyłączony.

Próba pobrania oficjalnych materiałów AZ.pl w środowisku roboczym dała odpowiedź proxy 403. Wymagania potwierdzone w Apache i MySQL służą do przygotowania instalacji przez FTPS i phpMyAdmin. Dostępność rozszerzeń, limity bazy, zasady katalogu i model CRON wymagają próby na faktycznym pakiecie AZ.pl. [Hosting](HOSTING_AZ_PL.md)

Otwarte są Sandbox Przelewy24, Sandbox PayU, KSeF TEST, KSeF XAdES, tryby offline i szczególne, faktyczny pakiet AZ.pl, SMTP i DNS, Google OAuth, aktualizacja TERYT, weryfikacja współrzędnych, optymalizacja wyszukiwania pełnotekstowego, przegląd prawny opinii, zasady kontaktów, regulamin sprzedaży, warunki abonamentów, zwroty, podatki i fiskalizacja, umowa operatora płatności, regulamin i moderacja reklam, przejrzystość, prywatność i zgody oraz AdSense. [Lista operacyjna](PRODUCTION_PAYMENT_CHECKLIST.md) [Rejestr techniczny](TECHNICAL_DEBT.md)
