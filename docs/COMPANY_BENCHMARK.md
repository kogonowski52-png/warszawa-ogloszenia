# Benchmark katalogu firm

Pomiar lokalny z 3 grudnia 2026 wykonano przez jądro HTTP Laravela w odizolowanych kontenerach. Scenariusze korzystały z PHP 8.4.28 i MySQL 8.4.13. Na każdy wariant przypada 20 mierzonych żądań po rozgrzaniu. p95 jest 19. uporządkowanym wynikiem z 20. Pomiar obejmuje renderowanie Blade lub JSON, sesję, CPU i pamięć procesu PHP. Pobieranie i kompresję plików sprawdzają testy funkcjonalne. W benchmarku użyto metadanych zdjęć.

| Firmy | Opinie | Usługi i realizacje | Zdjęcia | Równoczesne żądania | Czas łączny |
| ---: | ---: | ---: | ---: | ---: | ---: |
| 1 000 | 4 012 | 4 000 | 3 000 | 4 | 51.46 ms |
| 10 000 | 40 012 | 40 000 | 30 000 | 4 | 69.32 ms |
| 50 000 | 200 012 | 200 000 | 150 000 | 4 | 219.33 ms |
| 100 000 | 400 012 | 400 000 | 300 000 | 4 | 345.10 ms |

## Czas odpowiedzi według skali

Wartości w milisekundach, w każdej komórce mediana i p95.

| Scenariusz | 1 tys. | 10 tys. | 50 tys. | 100 tys. |
| --- | ---: | ---: | ---: | ---: |
| Katalog | 16.56 / 22.28 | 15.15 / 17.34 | 13.22 / 15.53 | 15.41 / 21.75 |
| FULLTEXT | 18.33 / 21.95 | 18.85 / 20.73 | 36.99 / 46.27 | 77.46 / 128.62 |
| Połączone filtry | 21.04 / 23.48 | 37.93 / 47.03 | 166.26 / 206.54 | 290.76 / 353.74 |
| Wizytówka | 17.21 / 20.13 | 17.88 / 19.77 | 24.14 / 43.32 | 15.80 / 25.21 |
| Kolejna strona opinii | 19.02 / 21.28 | 16.54 / 19.12 | 19.92 / 25.70 | 19.80 / 33.65 |
| Realizacja | 10.27 / 12.84 | 8.02 / 10.31 | 8.88 / 11.58 | 9.99 / 24.72 |
| Mapa JSON | 6.80 / 7.84 | 4.67 / 6.05 | 5.78 / 11.58 | 6.15 / 11.93 |
| Panel biznesowy | 12.07 / 17.43 | 9.04 / 14.04 | 20.02 / 34.23 | 11.77 / 20.34 |
| Statystyki | 14.66 / 18.71 | 11.75 / 17.99 | 13.16 / 19.92 | 21.79 / 32.81 |

## Koszt przy 100 tys. firm

| Scenariusz | SQL p50 / p95 (ms) | Zapytania p50 / p95 | CPU p50 / p95 (ms) | Szczyt PHP p50 / p95 (MiB) |
| --- | ---: | ---: | ---: | ---: |
| Katalog | 2.97 / 5.44 | 5 / 5 | 12.48 / 14.21 | 36 / 36 |
| FULLTEXT | 60.52 / 114.35 | 5 / 5 | 15.07 / 22.95 | 36 / 36 |
| Połączone filtry | 268.56 / 322.98 | 5 / 5 | 17.49 / 24.44 | 36 / 36 |
| Wizytówka | 5.07 / 9.38 | 12 / 12 | 11.79 / 17.31 | 36 / 36 |
| Kolejna strona opinii | 5.88 / 15.01 | 12 / 12 | 14.74 / 23.2 | 36 / 36 |
| Realizacja | 2.84 / 11.93 | 7 / 7 | 7.56 / 12.78 | 36 / 36 |
| Mapa JSON | 1.54 / 2.99 | 2 / 2 | 4.63 / 6.69 | 36 / 36 |
| Panel biznesowy | 3.86 / 9.07 | 11 / 11 | 8.6 / 12.81 | 36 / 36 |
| Statystyki | 8.65 / 16.59 | 13 / 13 | 11.63 / 15.4 | 36 / 36 |

Na tym zbiorze najbardziej kosztowne było wspólne filtrowanie po kategorii, promieniu, ocenie, numerze, portfolio, weryfikacji i reputacji. Dane wejściowe przypisują wszystkie firmy do tej samej kategorii i lokalizacji, co ogranicza selektywność indeksów w tej próbie. Na AZ.pl wartości zależą od danych, konfiguracji i obciążenia konta.

Pełny odczyt zapisuje się jako `company-benchmark.json` w artefakcie GitHub Actions. Skrypt `scripts/measure-companies.php` wymaga pustej bazy `wu08_benchmark` po migracjach i seedzie oraz `APP_ENV=testing`. Przebieg pakietu uruchamia wszystkie cztery skale. Zmienna `WU08_BENCH_MAX` pozwala ograniczyć rozmiar lokalnej próby. PCNTL służy wyłącznie równoległemu pomiarowi w środowisku testowym.
