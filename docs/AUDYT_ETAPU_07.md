# Audyt Etapu 07 · Komunikator i centrum powiadomień

Punktem wyjścia jest PR #5 i zweryfikowany commit `30f89346c4b70255e0306de5610a218631c48b49`, na którym powstała oddzielna gałąź `etap-07-komunikator-powiadomienia`. Kontrolę wykonano na odizolowanej instalacji testowej pod `/ogloszenia/`. Kod, skompilowane zasoby, czysty SQL i plik aktualizacji wytwarza ten sam przebieg. Prototypy A–D oraz zakres następnego etapu pozostają w oddzielnych pracach.

## Funkcje i weryfikacja

| Obszar | Zrealizowane funkcje i dowody |
| --- | --- |
| Rozpoczęcie i kontekst | Przycisk na publicznej ofercie, bezpieczny powrót po logowaniu, weryfikacja konta i publikacji, ochrona przed rozmową z samym sobą, deduplikacja według wątku i oferty. Aktualna cena, lokalizacja, zdjęcie i publiczny link, gdy oferta jest dostępna. |
| Skrzynka i rozmowa | Lista, filtry, ważne, archiwum, odczyt i ręczne nieprzeczytane. Tekst, historia, odpowiedzi cytujące, kopiowanie, status zapisania i odczytu. Wyszukiwanie ograniczone do własnych rozmów. Adaptacyjny polling od kursora, przerwy poza widoczną kartą, konfiguracja serwera oraz ETag. |
| Spójność zapisu | MySQL przechowuje wiadomość, pozycję i liczniki. Transakcyjne blokady uczestników i wątku oraz klucz idempotencji chronią ponowienia i równoczesne żądania. Przeglądarka traci odpowiedź po skutecznym zapisie i ponawia ten sam identyfikator. |
| Załączniki | Wielokrotne przesyłanie JPEG, PNG lub WebP z postępem, podglądem, ponowieniem i usuwaniem szkicu. Wspólny dekoder ze zdjęciami ogłoszeń, prywatne warianty WebP, rozmiar i kwota dyskowa. Osoba spoza rozmowy otrzymuje odmowę dla wątku, kursora i pliku. |
| Przedsiębiorcy | Skrzynka działa dla wszystkich własnych ofert, szablony z szybką odpowiedzią i ważne rozmowy. Statystyki zapytań i odpowiedzi ograniczone do konta. Udział firmy ma relację w bazie, a uprawnienie do wątku wynika z własnego członkostwa. |
| Prywatność i antyspam | Sprawdzenia IDOR, CSRF, renderowania treści, limity, wykrywanie powtarzanych wysyłek i ostrożne ostrzeżenia. Blokada w parze kont również dla innych ofert. Retencja i eksport są testowane. Zwykłe logi pozostają bez treści rozmów. |
| Moderacja | Zgłoszenie wiadomości, osoby lub wątku, lista stanów, decyzja i uzasadnienie. Dowód ograniczony do zgłoszonej wiadomości lub trzech wypowiedzi drugiej strony z chwili zgłoszenia. Odczyt tekstu, zdjęcia i decyzja wymagają uprawnień i są audytowane. |
| Centrum i preferencje | Ikony i liczniki, dzień zdarzenia, paginacja, filtry, odczyt, archiwum i przywrócenie. Preferencje według kanału, tematu i czasu. Zdarzenia ogłoszeń, zapisanych wyszukiwań, zmian bezpieczeństwa i administracji pochodzą z modułów portalu. |
| SMTP i CRON | Polski HTML i tekst, powiązane trasy portalu, krótkie przetwarzanie w MySQL, grupowanie, deduplikacja i retencja. Mailpit potwierdza testową odmowę połączenia i pojedynczą wysyłkę po przywróceniu SMTP. Skrypt CLI działa przy wyłączonych funkcjach PCNTL. |
| Administrator | Uprawnienia do moderacji, monitorowania, ustawień i komunikatów. Limity, retencja, polling, antyspam i załączniki w panelu. Szablony e-mail, podgląd grupy, potwierdzenie, zatrzymanie przetwarzania i audyt. |
| Interfejs D | Czytelny układ skrzynki i oferty, dymki, skupienie klawiatury, responsywność i pełnoekranowa rozmowa na telefonie. Wyniki automatycznej dostępności obejmują WCAG 2.2 AA testowany przez axe. Zrzuty przedstawiają autentyczną sesję testową z Chromium. |

[Komunikator](MESSAGING.md) · [Prywatność](MESSAGING_SECURITY.md) · [Powiadomienia](NOTIFICATIONS.md) · [Galeria](../artifacts/communications/README.md)

## Architektura i migracje

Portal utrzymuje Laravel 13, PHP 8.4, MySQL, Blade i Vite. Publiczny Apache serwuje `/ogloszenia/`, a prywatne pliki i obrazy są poza docroot. Sesje portalowe i istniejące kolejki używają bazy, ustawienia korzystają z cache plikowego. Etap 07 dodaje 14 tabel i jeden indeks listy obserwowanych ofert. MySQL przechowuje również granicę dowodu zgłoszenia, ustawienia członkostwa, powiadomienia i stan SMTP. Pliki SQL i Laravel używają tego samego schematu oraz znaczników migracji. [Architektura](ARCHITECTURE.md#etap-07--komunikacja-i-powiadomienia) · [ERD](DATABASE.md#erd-etapu-07)

## Wyniki kontroli

| Kontrola | Zweryfikowany efekt |
| --- | --- |
| PHP 8.4, Composer validate, lint PHP, Pint i Larastan | Sprawdzony format, platforma i typy z kodu aplikacji. Laravel uruchomiony na MySQL. |
| PHPUnit | 63 testy i 710 asercji. Regresja kont, ogłoszeń i wyszukiwarki oraz testy dostępu, historii, załączników, blokad, powiadomień i retencji. |
| MySQL 8.0.46 i 8.4.13 | Czysty import i aktualizacja kopii. Sprawdzone konta, trasy i powiązania katalogu oraz zachowany kursor starego alertu i jego ustawienie tygodniowe. |
| Apache, Playwright i axe | 14 kontroli instalacji, 4 regresje z danymi katalogu, 6 przepływów kont, 2 przepływy ogłoszeń, 4 przepływy katalogu oraz oddzielny scenariusz komunikacji. |
| Prototypy A–D | 116 testów Chromium, bez niepowodzeń i ponowień. |
| Instalacja i bezpieczeństwo prefiksu | HTTPS, osobny podkatalog, istniejąca strona domeny, ścieżki zasobów, cookies oraz odmowa publicznego uruchomienia CRON i odczytu prywatnych plików. |
| SMTP i prywatne pliki | Osobne sesje kupującego, ogłoszeniodawcy, osoby spoza wątku i moderatora. Odczyt, odpowiedź i zdjęcie, 404 poza rozmową, odrzucony zapis bez CSRF, dostęp dowodowy i wznowienie pojedynczego e-maila. |
| Kontrole GitHub Actions | **Fundament Laravel** publikuje spakowany ZIP, sumę, SQL, raport i własne zrzuty. **Prototypy** utrzymują regresję i zrzuty koncepcji A–D. Wynik najnowszego commitu jest widoczny na liście kontroli szkicu PR. |
| Wydajność | 20 żądań w każdym scenariuszu przy 10 tys., 100 tys. i milionie wiadomości. Udział zapytań SQL, CPU i pamięć PHP, p95, plany oraz cztery równoczesne odczyty opisuje raport pomiarowy. |

[Testy i odtwarzanie](TESTING.md#uruchomienie-etapu-07) · [Benchmark](MESSAGING_BENCHMARK.md) · [Historia workflow](https://github.com/kogonowski52-png/warszawa-ogloszenia/actions)

## Wykryte problemy i ograniczenia

- Kontrola GitHub Actions ujawniła, że opóźnione zdarzenie zamknięcia megamenu mogło przenieść fokus z aktywnego pola wyszukiwania. Poprawka zawsze zachowuje fokus, który użytkownik zdążył przenieść na inny element. Test regresji odtwarza tę kolejność przed sprawdzeniem podpowiedzi i nawigacji klawiaturą.
- Niezależny kursor odczytu usuwa przedwczesne potwierdzenie po wysłaniu własnego tekstu. Utrata odpowiedzi po zapisie zachowuje tę samą próbę, a kolejny odczyt potwierdza zapis.
- Powtarzany koszt FULLTEXT ograniczono przez jednorazowe wyznaczenie pasujących wątków w obrębie konta. Mediana wyszukiwania frazy testowej przy milionie wiadomości spadła z 3,15 s do około 214 ms.
- Przyjęcie e-maila przez serwer SMTP to wynik transportu. Niejednoznaczny wynik widać na monitorze kolejki i podlega weryfikacji z dostawcą. Prawdziwy SMTP i harmonogram AZ.pl wymagają próby.
- Formaty załączników obejmują JPEG, PNG i WebP. Obsługa PDF wymagałaby izolacji dokumentów. Retencja danych opiera się na czasie ostatniej aktywności, a dostęp do infrastruktury i kopii podlega kontroli operatora. Komunikacja używa HTTPS i przechowywania na serwerze bez E2E.
- Zweryfikowano Chromium na szerokościach 320, 390, 768 i 1440 px w zakresie nowych widoków. Automatyczny audyt nie zastępuje testu na fizycznych urządzeniach i z czytnikami ekranu.
- Oficjalne adresy dokumentacji AZ.pl 3 grudnia 2026 zwróciły odmowę przez proxy środowiska. Zgodność potwierdzono dla technicznej makiety Apache i MySQL. Rzeczywisty pakiet pozostaje do weryfikacji.
- Otwarte punkty Etapu 06 obejmują popularne sortowania i frazy przy 500 tys. ofert, TERYT 2018 i brak zweryfikowanych współrzędnych części lokalizacji. Zostały ujęte z kryteriami decyzji przed publikacją. [Dług techniczny](TECHNICAL_DEBT.md)

Paczka Etapu 07 jest przeznaczona do odbioru technicznego w środowisku testowym. Wdrożenie wymaga potwierdzenia rzeczywistej usługi i osobnej decyzji. [Instrukcja AZ.pl](INSTALLATION_AZ_PL.md) · [Aktualizacja i wycofanie](UPGRADE_STAGE_06_TO_07.md) · [Kolejka](NOTIFICATION_QUEUE.md)
