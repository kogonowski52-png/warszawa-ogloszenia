# Pomiar wydajności systemu reklamowego

Skrypt scripts/measure-advertising.php uruchamia się wyłącznie w izolowanej bazie wu12_benchmark. Mierzy selekcję kilku miejsc przy 1 tys., 10 tys. i 100 tys. kampanii historycznych, stronę główną bez reklam i z aktywnymi kampaniami oraz projekcję miliona zdarzeń. Wynik zawiera medianę, p95, SQL, liczbę zapytań, CPU PHP, pamięć, rozmiar danych i narzut pełnej odpowiedzi. Osobne scenariusze przeglądarkowe uruchamiają równoczesne rezerwacje i zużycie ostatniej jednostki. Pomiary 10 mln można uruchomić przez WU12_BENCH_EVENTS=10000000 po potwierdzeniu zasobów.

Bazowy opublikowany Etap 11 podawał p95 10,96 ms dla gotowego agregatu finansów, 6087,87 ms dla rejestru oraz 73,99 s dla odbudowy. W późniejszym lokalnym przebiegu Etapu 11 raportowano 20,05 ms, 6380,74 ms oraz 84695,17 ms. Zestawy mają różne warunki wykonania. Wynik Etapu 12 i warunki jego pomiaru są w audycie oraz w artefakcie GitHub Actions. [Audyt](AUDYT_ETAPU_12.md)
