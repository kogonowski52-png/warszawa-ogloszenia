# Benchmark komunikatora

W próbie z PHP 8.4.28 i MySQL 8.4.13 uruchomiono jądro HTTP Laravel i rzeczywiste zapytania MySQL. Baza syntetyczna to 1 000 rozmów i trzy osobne rozmowy używane do prób wysyłki. Konto odczytujące uczestniczy w połowie rozmów głównego zbioru. Pomiary wykonywano na tej samej maszynie z osobnym kontenerem MySQL i bazą w tmpfs. Urządzenie produkcyjne, ruch sieciowy, transfer obrazów i poczta wymagają odrębnych prób na rzeczywistym pakiecie AZ.pl.

Liczba wiadomości odnosi się do głównego zbioru przed dodatkowymi wysyłkami pomiarowymi. Na scenariusz przeprowadzono 20 pomiarów. Mediana i p95 dotyczą czasu całego żądania w PHP, czas SQL to suma pomiarów Laravel, a CPU oraz pamięć dotyczą procesu PHP. Rozmiar odpowiedzi podano przed kompresją. [Surowe pomiary, rozmiary i plany SQL](../artifacts/communications/messaging-benchmark.json)

| Wiadomości | Scenariusz | Mediana ms | p95 ms | Zapytania | SQL ms | CPU ms | Pamięć MiB |
| ---: | --- | ---: | ---: | ---: | ---: | ---: | ---: |
| 10 000 | Otwarcie skrzynki | 17,30 | 76,44 | 7 | 8,23 | 8,87 | 32 |
| 10 000 | Otwarcie rozmowy | 27,88 | 44,97 | 17 | 12,14 | 15,91 | 32 |
| 10 000 | Dwie nowe wiadomości | 8,86 | 15,16 | 7 | 5,85 | 3,47 | 32 |
| 10 000 | Wysłanie wiadomości | 12,88 | 29,49 | 18 | 7,82 | 5,79 | 34 |
| 10 000 | Liczniki | 2,73 | 4,21 | 3 | 1,27 | 1,71 | 34 |
| 10 000 | Centrum powiadomień | 14,04 | 22,92 | 5 | 2,25 | 11,06 | 36 |
| 10 000 | Wyszukiwanie w rozmowach | 14,59 | 18,84 | 7 | 6,45 | 8,99 | 36 |
| 100 000 | Otwarcie skrzynki | 15,80 | 32,32 | 7 | 6,47 | 9,55 | 36 |
| 100 000 | Otwarcie rozmowy | 22,86 | 29,35 | 17 | 9,70 | 14,30 | 36 |
| 100 000 | Dwie nowe wiadomości | 4,62 | 5,84 | 7 | 2,29 | 2,93 | 36 |
| 100 000 | Wysłanie wiadomości | 6,42 | 8,86 | 18 | 3,31 | 3,86 | 36 |
| 100 000 | Liczniki | 2,59 | 2,96 | 3 | 1,20 | 1,61 | 36 |
| 100 000 | Centrum powiadomień | 12,64 | 47,29 | 5 | 2,01 | 10,62 | 36 |
| 100 000 | Wyszukiwanie w rozmowach | 30,99 | 75,34 | 7 | 19,87 | 12,07 | 36 |
| 1 000 000 | Otwarcie skrzynki | 17,50 | 29,08 | 7 | 7,64 | 10,32 | 36 |
| 1 000 000 | Otwarcie rozmowy | 25,30 | 42,86 | 17 | 11,88 | 15,95 | 36 |
| 1 000 000 | Dwie nowe wiadomości | 4,53 | 9,01 | 7 | 2,31 | 2,80 | 36 |
| 1 000 000 | Wysłanie wiadomości | 7,97 | 11,09 | 18 | 3,90 | 4,93 | 36 |
| 1 000 000 | Liczniki | 3,13 | 3,60 | 3 | 1,46 | 2,04 | 36 |
| 1 000 000 | Centrum powiadomień | 12,49 | 16,71 | 5 | 2,17 | 10,75 | 36 |
| 1 000 000 | Wyszukiwanie w rozmowach | 213,89 | 460,41 | 7 | 204,38 | 10,91 | 36 |

## Ruch równoległy i plany

- 10 000 wiadomości, komplet czterech równoczesnych żądań w 29,77 ms czasu ściennego.
- 100 000 wiadomości, komplet czterech równoczesnych żądań w 39,94 ms czasu ściennego.
- 1 000 000 wiadomości, komplet czterech równoczesnych żądań w 40,07 ms czasu ściennego.

Cztery procesy odpytywały ten sam wątek przez niezależne sesje. Pomiar obejmuje uruchomienie i zakończenie procesów. Cursor historii używa indeksu `message_position`, a lista członkostwa `message_inbox` bez rosnącej paginacji offsetowej. Scenariusze odczytu symulują stan po rozgrzaniu aplikacji przez kolejne żądania. Dodatkowe komponenty serwera, obciążenie sąsiednich kont i wydajność dysku współdzielonego mogą zmienić wynik.

Pierwsze zapytanie wyszukiwania sprawdzało FULLTEXT wielokrotnie. Po materializacji zbioru pasujących wątków w obrębie konta mediana przy milionie wiadomości spadła z 3 145,61 do 213,89 ms w tej samej metodologii pomiarowej. Scenariusz używał frazy „Regeneracja”, obecnej w co 53. wiadomości. Wykonanie na hostingu i koszt innych rozkładów danych wymagają oddzielnej próby.

## Odtworzenie

Uruchom `bash scripts/stage07.sh` w środowisku testowym dla 10 i 100 tys. Do pomiaru miliona ustaw `WU07_BENCH_LARGE=1` i `WU07_BENCH_SAMPLES=20` dla `scripts/measure-messaging.php`, używając osobnej pustej bazy `wu07_benchmark` po migracjach i seedzie. Skrypt wymaga `APP_ENV=testing`. PCNTL służy wyłącznie równoległej próbie benchmarku. [Testowanie](TESTING.md)
