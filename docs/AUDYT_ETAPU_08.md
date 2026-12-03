# Audyt Etapu 08 · Katalog firm, wizytówki i opinie

Etap 08 rozbudowuje zweryfikowany commit `2f3c61e1a82f73b756c310425649f696f8c8cede` z PR #6. Zmiany są przeznaczone do odbioru w osobnym szkicu PR. Wdrożenie na AZ.pl wymaga oddzielnej próby, a Etap 09 pozostaje poza zakresem.

## Zakres techniczny

| Obszar | Zrealizowany przebieg |
| --- | --- |
| Konto i wizytówka | Istniejące dane rejestrowe, walidacja NIP, rozszerzenie o stabilny identyfikator, kreator z dziesięcioma krokami, osobne pola robocze i opublikowane. |
| Publikacja i katalog | Moderacja wersji, korekty, zawieszenie, siatka, lista, mapa, FULLTEXT, filtry, sortowanie, linki kanoniczne i 301. |
| Treści firmowe | Usługi, cennik, portfolio, zdjęcia i galerie, oddziały, godziny, certyfikaty, kontakt, obszar obsługi, własne ogłoszenia i obserwowanie. |
| Wiarygodność | Ręczne wnioski, sprawdzanie rejestru i reprezentacji, ręczne sprawdzenie telefonu, ważność, cofnięcia, wnioski o przekazanie i stanowisko dotychczasowego właściciela. |
| Opinie | Jedna opinia na konto i firmę, oceny szczegółowe, opcjonalne zdjęcia, moderacja, odpowiedzi, historia, zgłoszenia i odwołania. |
| Zapytania i zespół | Kontekst firmy w komunikatorze, zdjęcia, odpowiedzi, przypisania, statusy, prywatne notatki, zaproszenia i uprawnienia roli dla jednej firmy. |
| Pakiety i statystyki | Definicje i limity z bazy, czasowe przydziały, uprawnienia zespołu, zdarzenia ruchu, agregacja CRON, porównanie okresów i CSV. |
| Administracja | Kolejki profili, opinii i spraw, uzasadnienia, raport, dostosowanie limitów, kategorii i ram ważności pakietów, ślad dostępu do dowodów. |
| Dystrybucja | Archiwum z prywatną aplikacją, publicznym podkatalogiem, vendor, zbudowanymi zasobami, instrukcjami i SQL do instalacji lub aktualizacji. |

Migracja tworzy 23 tabele i rozszerza tabele ogłoszeń, rozmów oraz wiadomości. Wykorzystuje istniejące konta, katalog lokalizacji i kategorii, moduł komunikacji, kolejkę, SMTP i normalne mechanizmy hostingu współdzielonego. Test przejścia zachowuje starszy profil, sesję, ogłoszenie, odwzorowanie filtra, rozmowę, załącznik, powiadomienie, preferencje i wcześniejsze zdarzenie audytu. [Architektura](ARCHITECTURE.md#etap-08--katalog-firm) · [ERD](DATABASE.md#erd-etapu-08) · [Aktualizacja](UPGRADE_STAGE_07_TO_08.md)

## Bezpieczeństwo i prywatność

Przynależność do firmy i uprawnienie są sprawdzane przy odczycie i zapisie chronionych zasobów. `APP_KEY` i pliki prywatne pozostają poza docroot. Dane rejestrowe konta są oddzielone od informacji publikowanych. Dokumenty tożsamości pozostają poza formularzem. Zdjęcia są kodowane do WebP i rozdzielone na warianty. Token zaproszenia jest przypisany do konta i przechowywany jako skrót. Zmiana własności wymaga decyzji po sprawdzeniu podstawy oraz odcina dostęp starego zespołu do dalszej obsługi. Zachowana historia klienta jest dostępna dotychczasowym uczestnikom zgodnie z polityką komunikatora.

Oceny zbiorcze wynikają z opublikowanych opinii. „Kontakt przez portal” wynika ze zdarzenia komunikacji. Potwierdzone wykonanie usługi wymaga przyszłego źródła dowodu. Weryfikacja firmy wynika z podstaw sprawdzenia i ważnej decyzji. Przyznanie pakietu i wynik reputacji korzystają z odrębnych danych. [Bezpieczeństwo](SECURITY.md#etap-08--granica-firmy) · [Weryfikacja firmy](COMPANY_VERIFICATION.md) · [Wiarygodność opinii](REVIEW_VERIFICATION.md)

## Wyniki weryfikacji

| Kontrola | Wynik lokalny |
| --- | --- |
| PHPUnit na MySQL 8.4 | 67 testów i 931 asercji. |
| Playwright katalogu | Pięć pełnych przepływów na aplikacji pod Apache i §/ogloszenia/§. |
| Regresja prototypów A–D | 116 testów. |
| Dostępność i układ | axe WCAG A/AA na 21 zrzutach. Kontrola poziomego przewijania od 320 do 1920 px. Sprawdzono klawiaturę galerii, zmianę zdjęcia i powrót fokusu. |
| Instalacja i aktualizacja | Czysty import oraz aktualizacja wcześniejszych schematów na MySQL 8.0.46 i 8.4.13. Sprawdzono pustą instalację, zachowanie danych i odpowiedzi 403 lub 404 dla prywatnych ścieżek i CRON przez HTTP. |
| Analiza statyczna i zależności | PHP lint, Pint, Larastan i Composer validate. Audyty npm wykazały 0 podatności. Lokalny Composer audit wymagał niedostępnego endpointu Packagist. Wynik GitHub Actions jest dostępny w PR. |

Podczas prób poprawiono poziome przewijanie menu przy 320 px, odstępy na ścieżce nawigacji, adres powrotu do formularza po wczytaniu prywatnego zdjęcia i zapytanie SQL liczące zdjęcia realizacji. Przegląd objął oba warianty wizytówki, karty katalogu, formularze i panele na rzeczywistych zrzutach. [Galeria](../artifacts/companies/README.md) · [PR #7 i kontrole](https://github.com/kogonowski52-png/warszawa-ogloszenia/pull/7/checks)

## Wydajność

Lokalny pomiar obejmuje 1 tys., 10 tys., 50 tys. i 100 tys. firm, do 400 012 opinii i 300 tys. metadanych zdjęć. W największej skali mediana i p95 katalogu wyniosły 15,41 i 21,75 ms. Połączenie filtrów geograficznych, reputacji i weryfikacji osiągnęło 290,76 i 353,74 ms. Pełne wyniki obejmują SQL, liczbę zapytań, CPU, pamięć i cztery równoczesne żądania. [Metodyka i tabele](COMPANY_BENCHMARK.md)

## Ograniczenia i decyzje do odbioru

- Weryfikacja jest ręczna. Automatyczne integracje rejestrowe wymagają sprawdzenia aktualnych warunków oraz podstawy prawnej.
- Produkcyjne kampanie, AdSense, płatności i abonamenty przypadają na późniejsze etapy. Pakiety można przyznawać ręcznie, a wariant wizytówki i uprawnienia są stosowane na serwerze.
- Przed publikacją potrzebny jest przegląd prawny zasad opinii, retencji, procedury dowodowej i informacji o prywatności.
- Proxy środowiska zwróciło 403 dla oficjalnych artykułów i oferty AZ.pl. PHP CLI, FTPS, phpMyAdmin, rzeczywiste limity, CRON i SMTP wymagają próby na faktycznym pakiecie dostawcy.
- Utrzymano otwarte zagadnienia TERYT, precyzji punktów referencyjnych i czasów obciążenia wyszukiwarki z Etapu 06. [Hosting](HOSTING_AZ_PL.md) · [Dług techniczny](TECHNICAL_DEBT.md)

## Dowody i raporty

[Rzeczywiste zrzuty z Chromium](../artifacts/companies/README.md) · [Instrukcja instalacji](INSTALLATION_AZ_PL.md) · [SQL aktualizacji](UPGRADE_STAGE_07_TO_08.md)
