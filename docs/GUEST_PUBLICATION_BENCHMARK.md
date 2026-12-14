# Pomiar publikacji gości

`scripts/measure-guest-publications.php` działa na osobnej, pustej bazie z migracjami i słownikami, w środowisku testowym. W przebiegu odbiorowym generator tworzy 50 tys. kont i 50 tys. gości, 500 tys. ogłoszeń, 500 tys. zleceń i 250 tys. wygasłych tokenów. Co piąta publikacja to stary szkic. Domyślna skala jest używana przez workflow **Fundament Laravel**. Zmienna `WU141_BENCH_ROWS` służy do krótszych prób lokalnych.

Każdy scenariusz mierzy 24 wykonania i zapisuje medianę, p95 oraz maksimum. Obieg obejmuje zapis szkicu, wymianę tokenu, zapytania panelu, sprawdzenie limitu, panel administratora, przypisanie do konta i usuwanie wygasłych rekordów. Próby współbieżności uruchamiają osobne procesy startujące z tej samej bariery. Przy limicie jeden ma być jedna publikacja, a powtórzony zakup z tym samym kluczem ma wskazać jedno zamówienie.

Wynik odbiorowy trafia do `guest-publication-benchmark.json` w artefaktach GitHuba. Wynik należy oceniać razem z wersją bazy, skalą i budżetem wykonania CRON. Osobny pomiar AZ.pl pozostaje potrzebny przed wdrożeniem.

[Testy i wyniki](AUDYT_ETAPU_14_1.md) · [Macierz odbioru](STAGE_14_1_ACCEPTANCE_MATRIX.md)
