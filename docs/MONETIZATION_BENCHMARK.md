# Pomiary Etapu 11

PHP 8.4.28 i MySQL 8.4 w izolowanych kontenerach. Dane syntetyczne. Test mierzy całą metodę raportu wraz z SQL i przekształceniem odpowiedzi w PHP. Każdy pomiar pulpitu ma 20 próbek. Zakres tygodniowy 25 listopada – 2 grudnia 2026 jest wyrównany do strefy Europe/Warsaw używanej przez panel. Obie kolumny Etapu 11 korzystają z tej samej bazy i tego samego zakresu. Historyczny punkt odniesienia Etapu 10 wynosił p95 5 253,43 ms i używał zakresu UTC.

| Zamówienia | Rejestr p95 | Agregat p95 | SQL agregatu p95 | Zapytania | Odbudowa |
|---:|---:|---:|---:|---:|---:|
| 10 000 | 9,40 ms | 2,02 ms | 1,38 ms | 4 | 0,21 s |
| 100 000 | 405,96 ms | 2,67 ms | 2,07 ms | 4 | 6,76 s |
| 500 000 | 6 087,87 ms | **10,96 ms** | 9,20 ms | 4 | 73,99 s |

Przy 500 tys. zmierzono p95 CPU 2,52 ms i szczyt pamięci PHP 26 MiB. Kontrola odtworzenia porównała przychód, zwroty, liczbę zamówień i dzień kontrolny z rejestrem. Podczas odbudowy panel może użyć wolniejszego odczytu źródłowego. Ten pomiar nie ustala wydajności konta AZ.pl.

| Dane | Scenariusz | p95 całości | p95 SQL | Zapytania | p95 CPU | Szczyt PHP |
|---|---|---:|---:|---:|---:|---:|
| 10 tys. aktywnych | Selekcja miejsc | 10,15 ms | 6,32 ms | 4 | 4,22 ms | 24 MiB |
| 10 tys. aktywnych + 100 tys. historycznych | Selekcja miejsc | 10,20 ms | 6,84 ms | 4 | 4,90 ms | 24 MiB |
| 10 tys. aktywnych + 500 tys. historycznych | Selekcja miejsc | 9,23 ms | 6,48 ms | 4 | 3,95 ms | 24 MiB |
| 10 tys. abonamentów | Raport terminów | 130,03 ms | 127,65 ms | 15 | 4,67 ms | 26 MiB |
| 100 tys. abonamentów | Raport terminów | 1 883,99 ms | 1 881,72 ms | 15 | 12,87 ms | 26 MiB |

Raport abonamentów nadal łączy rejestry okien i zamówień przy odczycie. Powyżej 100 tys. terminów uzasadnione jest dalsze przeliczenie dziennych mierników abonamentów. Pełne wyniki z medianą, listą konta, CSV, webhookiem oraz testem rywalizacji o środki znajdują się w JSON artefaktu. [Metoda Etapu 10](PAYMENT_BENCHMARK.md)
