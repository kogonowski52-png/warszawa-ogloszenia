# Pomiary finansów

`scripts/measure-finance.php` używa pustej bazy `wu10_benchmark` i działa z zasianymi zamówieniami, płatnościami, dokumentami, zwrotami i audytem. Skale to 10 tys., 100 tys. i 500 tys. zamówień. Pomiar rozdziela odpowiedź aplikacji, czas SQL i CPU procesu, liczbę zapytań i pamięć szczytową. Sekcja współbieżności rejestruje decyzje czterech procesów ubiegających się o to samo saldo zwrotu.

Kolejka na AZ.pl ma wspólną dzierżawę, limit porcji, backoff i blokady rekordów. Portal korzysta z MySQL i lokalnego cache. W benchmarku operatorzy zewnętrzni nie są odpytywani. Wynik opisuje wydajność w testowym środowisku i wymaga porównania z rzeczywistymi limitami AZ.pl.

[Podsumowanie pomiarów i artefakty](AUDYT_ETAPU_10.md)

## Wynik po optymalizacji

Pomiar z 4 grudnia 2026 wykonano lokalnie na PHP 8.4.28 i MySQL 8.4.13. Dane obejmują 30 dni. Pulpit mierzy podsumowanie tygodnia, lista pobiera 25 wyników, CSV eksportuje wycinek daty, a pomiar webhooka obejmuje przyjęcie podpisanego zdarzenia w Laravel. Pomiary 20 żądań lub 8 eksportów nie obejmują sieci operatora.

| Zamówienia | Operacja | Próbki | Mediana ms | p95 ms | SQL p95 ms | SQL zapytania p95 | CPU PHP p95 ms | Pamięć MiB |
|---:|---|---:|---:|---:|---:|---:|---:|---:|
| 10 000 | Pulpit | 20 | 9,38 | 14,77 | 11,10 | 5 | 1,48 | 26 |
| 10 000 | Lista konta | 20 | 11,22 | 12,34 | 12,18 | 1 | 0,55 | 26 |
| 10 000 | CSV | 8 | 0,91 | 68,17 | 0,94 | 1 | 10,11 | 26 |
| 10 000 | Webhook | 20 | 5,75 | 7,12 | 1,64 | 4 | 4,14 | 26 |
| 100 000 | Pulpit | 20 | 389,77 | 1371,06 | 1369,51 | 5 | 10,47 | 26 |
| 100 000 | Lista konta | 20 | 1,20 | 7,48 | 6,95 | 1 | 4,02 | 26 |
| 100 000 | CSV | 8 | 1,43 | 1596,24 | 1593,73 | 1 | 2,94 | 26 |
| 100 000 | Webhook | 20 | 5,14 | 17,38 | 8,87 | 4 | 9,81 | 26 |
| 500 000 | Pulpit | 20 | 3611,13 | 5253,43 | 5251,85 | 5 | 16,40 | 26 |
| 500 000 | Lista konta | 20 | 17,47 | 105,81 | 103,50 | 1 | 3,88 | 26 |
| 500 000 | CSV | 8 | 133,86 | 1306,13 | 1300,69 | 2 | 9,74 | 26 |
| 500 000 | Webhook | 20 | 11,34 | 25,99 | 9,05 | 4 | 14,10 | 26 |

Indeksy pokrywają sumy i filtrowanie czasu. Raport grupuje produkty i VAT w jednym zapytaniu. Liczba zapytań pulpitu spadła z 7 do 5. Przy 500 tys. zamówień odczyt spadł z p95 21,97 s w pierwszym przebiegu do p95 5,25 s w przebiegu po zmianach. Łączny czas SQL dominuje nad czasem PHP. Odczyt okresu przy największej skali pozostaje punktem pomiarowym na docelowym pakiecie AZ.pl.

Na każdej skali cztery oddzielne procesy próbowały rezerwować to samo saldo. Jedno żądanie otrzymało rezerwację 1 000 gr, pozostałe trzy zostały odrzucone. Zapis zamówienia zachował 1 000 gr i nie przekroczył wpłaty 1 230 gr.
