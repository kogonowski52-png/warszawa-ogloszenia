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
