# Pomiar giełdy zleceń

`scripts/measure-service-requests.php` uruchamia się po migracji wyłącznie w pustej bazie `wu09_benchmark` z `APP_ENV=testing`. Pomiar obejmuje 10 000, 100 000 i 500 000 zleceń, 10 000 firm, wersje ofert, rozmowy i zdarzenia. Mniejszy lokalny przebieg można wymusić przez `WU09_BENCH_MAX`.

Każdy scenariusz wykonuje rozgrzewkę i 20 prób. Mierzone są mediana i p95 czasu obsługi, czasu SQL, liczby zapytań, czasu CPU procesu, szczytowej pamięci PHP i rozmiaru odpowiedzi. Raport zawiera również cztery równoczesne odczyty oraz `EXPLAIN` listy i wyszukiwania. HTTP jest obsługiwane przez kernel Laravel w izolowanym procesie. Blokada ostatniego kredytu ma osobną próbę równoległych żądań pod Apache.

Dane są syntetyczne i służą do porównywania planów oraz regresji. Wyniki rzeczywistego przebiegu znajdują się w `service-request-benchmark.json` i raporcie odbioru. Opóźnienia sieci, limity hostingu i konfiguracja współdzielonego serwera AZ.pl będą mierzone oddzielnie.

## Pomiar kontrolny po optymalizacji

Wymiar czasu to milisekundy. Pary oznaczają medianę i p95. Pamięć to szczyt procesu PHP. Kontrolny przebieg wykonano na PHP 8.4.28 i MySQL 8.4.13 w środowisku testowym.

| Operacja | 10 tys. | 100 tys. | 500 tys. | Zapytania p95 przy 500 tys. |
|---|---:|---:|---:|---:|
| Najnowsze zlecenia | 38,58 / 58,12 | 34,25 / 48,77 | 29,86 / 31,32 | 4 |
| Wyszukiwanie FULLTEXT | 33,64 / 51,00 | 80,20 / 173,73 | 563,99 / 1020,86 | 4 |
| Filtr promienia | 45,27 / 94,25 | 45,68 / 76,15 | 26,97 / 28,33 | 4 |
| Porównanie ofert | 18,29 / 34,68 | 10,78 / 19,99 | 8,20 / 8,89 | 7 |
| Panel klienta | 15,55 / 25,91 | 14,54 / 19,95 | 10,81 / 11,40 | 12 |
| Panel firmy | 16,28 / 23,00 | 24,77 / 37,54 | 9,11 / 10,03 | 7 |
| Statystyki bez cache | 8,45 / 15,93 | 51,59 / 105,12 | 226,80 / 289,41 | 5 |
| Dopasowania w oknie CRON | 211,92 / 279,17 | 212,09 / 251,11 | 150,92 / 173,15 | 42 |
| Złożenie oferty | 10,70 / 67,71 | 15,56 / 34,27 | 11,87 / 15,38 | 22 |
| Zużycie uprawnienia | 3,07 / 11,08 | 4,72 / 10,62 | 3,20 / 3,64 | 7 |

Próba 500 tys. obejmowała 10 tys. firm, 71 492 oferty, 23 809 rozmów i 500 063 zdarzenia. Cztery równoległe odczyty zakończyły się po 575,55 ms. Przy tej skali pomiar wyszukiwania miał p95 SQL 975,74 ms, p95 CPU 43,80 ms oraz szczyt pamięci 34 MiB. Statystyki bez cache miały p95 SQL 282,54 ms, p95 CPU 9,22 ms i szczyt pamięci 36 MiB. Wyniki i plany zapytań z przebiegu wydania są w artefakcie CI.
