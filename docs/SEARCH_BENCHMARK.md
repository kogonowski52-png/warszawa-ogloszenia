# Benchmark wyszukiwarki

Weryfikacja korzysta z `scripts/measure-search.php`, osobnej pustej bazy `wu06_benchmark` i środowiska testowego. Uruchomienie pakietu sprawdza 10 tys. i 100 tys. ofert w MySQL 8.4. Opcja `WU06_BENCH_LARGE=1` dodaje 500 tys. przy dostępnych zasobach. `WU06_BENCH_SAMPLES` ustala liczebność próbek.

Scenariusze obejmują frazę popularną i rzadką, frazę z ceną, kategorię z fasetami, kilka atrybutów, cenę w kolejności malejącej, promień, mapę, autocomplete i brak wyników. Rejestrowane są czas żądania, suma SQL, liczba zapytań, CPU PHP, szczyt pamięci i liczba bajtów. Przy co najmniej 20 próbach zapisuje się p95. Osobna próba uruchamia cztery równoległe procesy i potwierdza ich wyniki. `EXPLAIN` i `EXPLAIN ANALYZE` odnoszą się do wybranych zapytań wynikowych.

Odczyt odbywa się przez jądro Laravel, z rzeczywistym połączeniem MySQL. Graficzny transfer zdjęć i HTTP sieci użytkownika są poza pomiarem. Wyniki i porównanie z Etapem 05 znajdują się w audycie. [Audyt](AUDYT_ETAPU_06.md)
