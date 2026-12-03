# Pomiar giełdy zleceń

`scripts/measure-service-requests.php` uruchamia się po migracji wyłącznie w pustej bazie `wu09_benchmark` z `APP_ENV=testing`. Pomiar obejmuje 10 000, 100 000 i 500 000 zleceń, 10 000 firm, wersje ofert, rozmowy i zdarzenia. Mniejszy lokalny przebieg można wymusić przez `WU09_BENCH_MAX`.

Każdy scenariusz wykonuje rozgrzewkę i 20 prób. Mierzone są mediana i p95 czasu obsługi, czasu SQL, liczby zapytań, czasu CPU procesu, szczytowej pamięci PHP i rozmiaru odpowiedzi. Raport zawiera również cztery równoczesne odczyty oraz `EXPLAIN` listy i wyszukiwania. HTTP jest obsługiwane przez kernel Laravel w izolowanym procesie. Blokada ostatniego kredytu ma osobną próbę równoległych żądań pod Apache.

Dane są syntetyczne i służą do porównywania planów oraz regresji. Wyniki rzeczywistego przebiegu znajdują się w `service-request-benchmark.json` i raporcie odbioru. Opóźnienia sieci, limity hostingu i konfiguracja współdzielonego serwera AZ.pl będą mierzone oddzielnie.
