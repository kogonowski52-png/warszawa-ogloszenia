# Benchmark pulpitu Etapu 14

Pomiar w Laravel obejmuje obsługę żądania wraz z autoryzacją i renderowaniem Blade. Środowisko testowe korzystało z PHP 8.4.28 i MySQL 8.4.13. Zbiór zawierał 100 tys. kont, 500 tys. ogłoszeń, 100 tys. firm, 500 tys. zleceń, 500 tys. zamówień oraz 1 mln własnych zdarzeń reklamowych. Każdy wariant obejmował 25 prób po rozgrzaniu silnika. Zimny wariant czyścił cache aplikacji, pozostawiając działający serwer MySQL.

| Zakres i cache | Mediana HTTP | p95 HTTP | Mediana SQL | p95 SQL | Zapytania | p95 pamięci PHP |
|---|---:|---:|---:|---:|---:|---:|
| 7 dni, zimny | 73,90 ms | 79,31 ms | 44,45 ms | 48,99 ms | 40 | 36 MiB |
| 7 dni, rozgrzany | 26,78 ms | 31,07 ms | 1,65 ms | 2,36 ms | 4 | 42 MiB |
| 30 dni, zimny | 130,30 ms | 137,50 ms | 100,42 ms | 106,05 ms | 40 | 46 MiB |
| 30 dni, rozgrzany | 24,60 ms | 26,15 ms | 1,32 ms | 1,68 ms | 4 | 52 MiB |

Przed przeniesieniem liczników katalogowych do CRON zimny odczyt 30 dni miał p95 4448,02 ms. Próbne przygotowanie liczników dla pełnego zbioru zajęło 4,47 s w niezależnych partiach. Produkcyjny CRON ogranicza budżet czasu i wznawia pracę od ostatniego zapisanego kursora. Wartości wcześniej obliczone są dostępne do publikacji następnej partii.

SQL do analizy z zakresami dat korzystał z indeksów `admin_listings_published` i `admin_users_created`. Porównanie rejestru finansowego i agregatu dało po 615 000 000 groszy brutto. Rejestr i agregat zawierały po 900 000 kwalifikowanych emisji oraz 100 000 kliknięć w agregacie własnych reklam. Kolejne uruchomienia stosują skrypt `scripts/measure-admin.php` i publikują `admin-benchmark.json` w GitHub Actions. Wynik dotyczy środowiska próby. Przepustowość i opóźnienie na docelowym AZ.pl wymagają pomiaru.

## Porównanie Etapu 14 FIX

Po pomiarze bazowym ten sam skrypt mierzy koszty filtrowanych ekranów zgłoszeń, rejestracji, kolejki i audytu. Każda tabela próby zawiera 10 tys. syntetycznych wierszy. Pomiar obejmuje 25 przejść przez autoryzację, zapytania i renderowanie Blade z zimnym cache aplikacji. Ekran audytu odczytuje ograniczone strony z dozwolonych tabel źródłowych. Historia kolejki liczy dane z agregatów dobowych.

Dane porównawcze oraz liczbę zapytań, SQL i użycie pamięci publikuje `admin-benchmark.json`. Wyniki dotyczą środowiska próby. Przepustowość i opóźnienie na docelowym AZ.pl wymagają pomiaru.
