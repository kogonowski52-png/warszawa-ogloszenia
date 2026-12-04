# Pomiary finansów

`scripts/measure-finance.php` używa pustej bazy `wu10_benchmark` i działa z zasianymi zamówieniami, płatnościami, dokumentami, zwrotami i audytem. Skale to 10 tys., 100 tys. i 500 tys. zamówień. Pomiar rozdziela odpowiedź aplikacji, czas SQL i CPU procesu, liczbę zapytań i pamięć szczytową. Sekcja współbieżności rejestruje decyzje czterech procesów ubiegających się o to samo saldo zwrotu.

Kolejka na AZ.pl ma wspólną dzierżawę, limit porcji, backoff i blokady rekordów. Portal korzysta z MySQL i lokalnego cache. W benchmarku operatorzy zewnętrzni nie są odpytywani. Wynik opisuje wydajność w testowym środowisku i wymaga porównania z rzeczywistymi limitami AZ.pl.

[Podsumowanie pomiarów i artefakty](AUDYT_ETAPU_10.md)
