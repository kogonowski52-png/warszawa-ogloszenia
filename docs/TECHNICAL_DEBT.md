# Rejestr długu technicznego

## Odbiór instalacji Etapu 14

Przed publikacją Xostroleka.pl pozostają do potwierdzenia aktualny pakiet AZ.pl, limity MySQL i zasoby konta, rzeczywisty harmonogram CRON, poczta SMTP i DNS oraz migracja starej witryny. Otwarte integracje obejmują Sandbox Przelewy24 i PayU, KSeF TEST, XAdES i tryby offline, Google OAuth, certyfikowane CMP i weryfikację AdSense. Wymagane są aktualizacja danych lokalizacyjnych, dalsza optymalizacja wyszukiwania pełnotekstowego, przegląd prawny i zatwierdzenie konfiguracji podatkowej.

Stan technicznych scenariuszy operacji ofert, pomocy, rejestracji, kolejki i audytu opisuje macierz odbioru. Przed produkcją właściciel potwierdza retencję potwierdzonych zgłoszeń pomocy i procedurę finansową dla świadczeń związanych z pierwotną kategorią. Źródłowe dzienniki zachowują dotychczasowe okresy retencji. [Macierz](STAGE_14_ACCEPTANCE_MATRIX.md)

| Priorytet | Stan | Plan rozwiązania i warunek odbioru |
| --- | --- | --- |
| P0 | Zgodność faktycznego pakietu AZ.pl pozostaje do potwierdzenia. | Przed planowaniem publikacji przeprowadzić diagnostykę przy PHP 8.4, MySQL 8.0+, Apache, prywatnym katalogu, limitach transferu i wykonania, CRON i SMTP. Udokumentować próbę instalacji i aktualizacji przez FTPS i phpMyAdmin. |
| P1 | Popularna fraza przy 500 tys. ofert w Etapie 06 miała medianę około 4,77 s, sortowanie cenowe około 3,07 s. | Przed publikacją odtworzyć profil zapytań na reprezentatywnym zbiorze, uzgodnić budżet czasu i ocenić indeksy lub agregacje. Zamknąć temat pomiarem po poprawkach lub zaakceptować jawnie z udokumentowanym limitem i monitoringiem. |
| P1 | Aktualne źródło części nazw lokalizacji to TERYT 2018. | Przed publikacją sprawdzić bieżące źródło TERYT, zaktualizować stabilne klucze z próbą porównawczą na kopii lub zaakceptować jawnie zakres użytych danych i datę aktualizacji. |
| P1 | Część lokalizacji nie ma zweryfikowanych współrzędnych. | Przed publikacją udokumentować kompletność i pochodzenie. Uzupełnić wiarygodne punkty i sprawdzić wyszukiwanie promieniowe lub uzgodnić świadomie dostępny zakres wyszukiwania geograficznego. |
| P2 | Parser wyników SMTP rozróżnia odmowę połączenia i stan niepewny. Współdzielony harmonogram wpływa na opóźnienie e-maili. | Przed publikacją zweryfikować próbę z rzeczywistym SMTP i obserwacją stanów. Podczas eksploatacji oceniać niepewne pozycje z logami dostawcy. Zmianę kanału lub transportu rozpatrzyć wraz z wynikami prób. |
| P2 | Eksport dużej liczby wiadomości korzysta z porcjowanej odpowiedzi HTTP i podlega limitowi wykonania na hostingu. | Przed publikacją zweryfikować proces dostępu do większych zbiorów i procedurę usuwania danych osobowych z treści i kopii. |

[Pomiary wyszukiwarki](SEARCH_BENCHMARK.md) · [Dane lokalizacyjne](LOCATION_DATA_SOURCES.md) · [Diagnostyka hostingu](HOSTING_DIAGNOSTICS.md)

## Etap 08

- Warunki konta AZ.pl, rzeczywiste limity MySQL i CRON oraz kompatybilność FTPS i phpMyAdmin wymagają sprawdzenia na odizolowanej instalacji dostawcy. Wyniki CI mierzą kontrolowane środowisko.
- Aktualność TERYT, precyzja punktów referencyjnych i pomiary wydajności wyszukiwarki Etapu 06 pozostają otwarte. [Źródła](LOCATION_DATA_SOURCES.md) · [Benchmark ofert](SEARCH_BENCHMARK.md)
- Integracje CEIDG, KRS i REGON zależą od warunków dostępu i analizy podstaw prawnych. Weryfikacja Etapu 08 ma ścieżkę ręczną.
- Dowód wykonania usługi, automatyczne płatności i emisja sponsorowana wymagają źródeł i procesów kolejnych etapów. [Wiarygodność opinii](REVIEW_VERIFICATION.md) · [Pakiety](COMPANY_ENTITLEMENTS.md)

## Otwarte kwestie giełdy

- Sprawdzenie wpływu popularnych fraz i sortowania budżetu przy setkach tysięcy wierszy na limity AZ.pl.
- Potwierdzenie limitów CPU, RAM, wykonania CRON, liczby połączeń i konta MySQL na docelowym hostingu.
- Konfiguracja SMTP, DNS oraz produkcyjnego OAuth Google.
- Aktualizacja źródłowych danych TERYT i uzupełnienie brakujących punktów referencyjnych.
- Weryfikacja prawna opinii, umów, okresów retencji i zasad udostępniania lub sprzedaży kontaktów.
- Określenie obsługi istotnej zmiany warunków po wyborze, jeśli strony mają przyjąć ją bez rezygnacji i ponownego procesu ofertowego.
- Weryfikacja infrastruktury i zabezpieczeń płatności przed włączeniem sprzedaży.

## Etap 10 · kwestie przed uruchomieniem finansów

- Próby P24, PayU i KSeF na prawdziwych środowiskach testowych, mapowanie eksportów konkretnych stanowisk oraz odpowiedzi przy niejednoznacznych zwrotach.
- Potwierdzenie wymogów VAT, ewidencji B2C, trybu KSeF i obowiązków szczególnych z księgowością. Obsługa XAdES, offline i awarii wymaga oddzielnej walidacji.
- Przegląd prawny regulaminu sprzedaży własnych usług, odstąpienia, prezentacji obniżek, opinii i dostępu do kontaktów.
- Weryfikacja limitów AZ.pl, wydajności z rzeczywistym połączeniem MySQL, SMTP/DNS, publicznego HTTPS i produkcyjnego Google OAuth.
- Ręczne procesy rozbieżności, szczególnych korekt i sporów z raportów operatora wymagają potwierdzenia po pierwszym rzeczywistym obiegu sandbox.

[Zestaw działań odbiorowych](PRODUCTION_PAYMENT_CHECKLIST.md) · [Poprzednie pomiary](SEARCH_BENCHMARK.md)

## Etap 11 · monetyzacja

Odczyt raportów abonamentowych przy 100 tys. terminów osiągnął p95 ok. 1,88 s w benchmarku syntetycznym. Ustal docelową częstotliwość raportów i rozważ przyrostową projekcję okresów. Wymagane potwierdzenia operatora, produkcyjnego AZ.pl, podatków i polityki handlowej opisuje audyt. [Pomiary](MONETIZATION_BENCHMARK.md)

## Etap 12 · otwarte prace

W rejestrze pozostają analiza wolumenu i retencji, prawna kwalifikacja pomiaru reklam, niezależna weryfikacja jakości ruchu, dostępność okna importu na produkcyjnym MySQL oraz procedury reklamowe. Obecne ograniczenia funkcjonalne i techniczne opisuje audyt. [Audyt](AUDYT_ETAPU_12.md)

## Etap 13 · otwarte warunki integracji

Wymagane są próby konkretnego certyfikowanego CMP i Google Privacy & Messaging na docelowej domenie, potwierdzenie rzeczywistego odczytu ads.txt, akceptacja regulaminu i prywatności, weryfikacja uprawnień oraz hostów CSP dla rzeczywistego dostawcy, i odczyt raportu rzeczywistego konta przez OAuth o ograniczonym zakresie. Pomiary testowego renderera nie obejmują opóźnień ani zmienności zewnętrznych kreacji. Analityka Google wymaga osobnego wdrożenia. [Instrukcja CMP](CMP.md) · [Audyt](AUDYT_ETAPU_13.md)

## Warunki wdrożenia Etapu 14.1

- Zmierz operacje oraz CRON na rzeczywistym przydziale AZ.pl. Liczby z kontenera i CI opisują środowiska pomiarowe.
- Zatwierdź regulamin, podstawy wysyłki i retencję potwierdzonych publikacji, rozmów oraz rozliczeń.
- Dodatkowa weryfikacja SMS zależy od wyboru operatora, oceny prywatności i sprawdzenia transportu w osobnym trybie testowym.

## Warunki wdrożenia redakcji

Rzeczywista próba AZ.pl obejmuje bezpieczny odczyt publicznych źródeł, opóźnienia DNS, limity SMTP, retencję, przepustowość CRON i obciążenie bazy. Przed wykorzystaniem źródeł produkcyjnych potrzebne są zatwierdzone zasady licencji, a przed obowiązywaniem dokumentów potwierdzenie ich przeglądu prawnego. Niepewne odpowiedzi SMTP wymagają uzgodnienia z dostawcą. [Pomiary](CMS_BENCHMARK.md)

## Stanowisko po odtworzeniu Cloud

Podgląd można zbudować ponownie z gałęzi i skryptów demonstracyjnych. Kontrola przed publikacją blokuje prywatne pliki uruchomieniowe oraz wykryte poświadczenia. Dostęp do właścicielskiego podglądu zależy od aktywnej instancji Cloud. Progi wydajności należy potwierdzić na docelowych limitach hostingu i na rzeczywistych danych o rozkładzie kategorii. [Odtworzenie](STAGE15_PREVIEW.md) · [Pomiar](CMS_BENCHMARK.md)
