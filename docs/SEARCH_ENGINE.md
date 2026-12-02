# Silnik wyszukiwania

`SearchCriteria` waliduje białą listę i tworzy uporządkowany zestaw parametrów URL. `SearchQuery` buduje wspólny zbiór dla listy, liczby wyników, faset, mapy i alertów. Warunek `Listing::publicCatalog()` weryfikuje status, datę, widoczność, autora, kategorię i lokalizację.

Dokument FULLTEXT zawiera publiczny tytuł, opis, widoczne atrybuty, nazwę prezentowaną w ofercie, kategorię i lokalizację. Dopasowanie tytułu podnosi ocenę trafności. Rekordy Etapu 05 bez dokumentu korzystają z wcześniejszego FULLTEXT tytułu i opisu oraz JSON atrybutów. Po uzupełnieniu indeksu jego numer wersji pozwala pominąć tę ścieżkę i czytać indeks FULLTEXT bez materializacji sumy zbiorów. Publikacja aktualizuje dokument, wartości i numer wersji w jednej transakcji. CRON obsługuje do 25 rekordów i omija wiersze zablokowane przez równoległą publikację. Dane kontaktowe pozostają w chronionych kolumnach i trasach.

Wyniki są paginowane po 12, z deterministycznym identyfikatorem w każdym sortowaniu. Liczenie zatrzymuje się po 5001 wynikach. Autocomplete korzysta z osobnych indeksów prefiksowych, odczekuje 270 ms, anuluje zastąpione żądanie i pokazuje najwyżej 14 pozycji. Propozycje redakcji i rzeczywista popularność są jawnie podpisane. [Filtry](SEARCH_FILTERS.md) · [Benchmark](SEARCH_BENCHMARK.md)
