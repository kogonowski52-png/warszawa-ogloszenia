# Audyt Etapu 09

Zakres bazowy to PR #7 i commit `74ecacc671cbc8037e543e795e4ad5eb23be141c`. Implementacja zachowuje koncepcję D oraz działanie w podkatalogu `/ogloszenia/`. Status odbioru zależy od przebiegu kontrolnego na końcowym commicie.

| Obszar | Dowód |
|---|---|
| Zlecenie, rewizje, moderacja, zdjęcia i prywatność | `ServiceRequestsTest` oraz próby przeglądarkowe |
| Dopasowania, oferty, kontrakt i opinia | `ServiceRequestsTest`, scenariusze Chromium i zadania CRON |
| Dostęp, kredyty i odwołanie delegacji | `ServiceRequestsTest` oraz równoczesne żądania HTTP |
| Czysty import i upgrade | `scripts/stage09.sh` na MySQL 8.0 i 8.4 |
| Interfejs i dostępność | Galeria Chromium, Axe i sprawdzenie szerokości od 320 do 1920 px |
| Wydajność | `service-request-benchmark.json` |
| Instalacja | ZIP, SHA-256, instrukcje i test rozpakowanej paczki na Apache |

Mechanizm kontaktów jest konfigurowalnym uprawnieniem portalu. Zgoda klienta dotyczy wskazanej firmy i pól. Etap nie uruchamia płatności i nie wymaga dodatkowych usług na produkcji. Instalacja pozostaje procesem FTPS i phpMyAdmin.

## Otwarte kwestie

Sprawdzenie limitów rzeczywistego AZ.pl, SMTP i DNS na domenie, OAuth produkcyjny, przegląd prawny opinii, retencja i sprzedaż kontaktów wymagają oddzielnej weryfikacji. Oznaczenia automatyczne w kolejce moderacji mają charakter sygnałów. Geokodowanie dla obszarów bez punktu referencyjnego zależy od istniejącego katalogu. Wznowienie puli dopasowań następuje po publikacji lub ponownym otwarciu zlecenia.

## Zakres odbioru

Moduł używa 22 dodatkowych tabel i rozszerza kontekst istniejących rozmów oraz podstawy opinii. Test czystego importu weryfikuje pustą giełdę i załadowane 39 definicji formularzy. Próba aktualizacji wykonuje import do istniejącej bazy testowej z kontem, firmą, pracownikiem, pakietem, usługą, portfolio i opinią. Kontroluje zachowanie rozmów z ogłoszeń i z katalogu firm.

W przeglądarce zarejestrowano użytkownika, wysłano zlecenie do moderacji i porównano dwie oferty z kosztorysami. Rejestr chronionych uprawnień ma próbę równoległych żądań o ostatni kredyt. Osobne próby sprawdzają odczyt z cudzej sesji, tryb prywatnego zaproszenia, reklamację na konkretne użycie i odwołanie od decyzji. Zrzuty pokazują rzeczywiście wyrenderowane widoki, od publicznej giełdy po wybór wykonawcy i panel kredytów.

Testowy interfejs pod Apache zachowuje ścieżki w podkatalogu `/ogloszenia/`. Instalator, oddzielne pliki publiczne i prywatne, diagnostyka, wywołanie CRON, konfiguracja SMTP i map pochodzą z tej samej paczki. Strona główna testowej domeny zachowuje swój plik kontrolny.

## Wynik kontroli lokalnych

Pełny przebieg PHPUnit przeszedł z wynikiem 74 testów i 1083 asercji. Przeszło także siedem przepływów Chromium, w tym odrzucenie dostępu do cudzych danych, odtworzenie SMTP po utracie połączenia i dwa równoczesne żądania o ostatni kredyt. Próby szerokości obejmowały 320, 390, 768, 1024 i 1920 px. Galeria zawiera 19 zapisanych widoków.

## Wynik pomiaru kontrolnego

Dla 500 tys. zleceń p95 listy wyniosło 31,32 ms, a pełnotekstowego wyszukiwania 1020,86 ms. Statystyki bez odczytu z cache osiągnęły p95 289,41 ms. Wąskim gardłem pełnego tekstu pozostaje czas zapytania SQL przy popularnych frazach. Ograniczenia AZ.pl i czas domenowego SMTP pozostają poza zakresem tego pomiaru.

[Pełna metodyka i tabela pomiarów](REQUEST_BENCHMARK.md) · [Aktualizacja i wycofanie](UPGRADE_STAGE_08_TO_09.md) · [Prywatność](LEAD_PRIVACY.md) · [Dopasowanie](CONTRACTOR_MATCHING.md) · [Model monetyzacji](LEAD_MONETIZATION.md)

## Artefakty i status

Otwórz szkic [PR #8](https://github.com/kogonowski52-png/warszawa-ogloszenia/pull/8) i wybierz przebieg **Fundament Laravel** dla ostatniego commitu. Artefakt `warszawa-uslugi-etap-09` zawiera ZIP, SHA-256, import i protokoły. `aktualizacja-etap-08-do-09` zawiera sam SQL aktualizacji, a `galeria-etap-09` zawiera indeks HTML oraz obrazy PNG. Raport weryfikacji hostingu dotyczy środowiska Apache i MySQL w CI. Odbiór na rzeczywistym AZ.pl pozostaje przed uruchomieniem produkcyjnym.
