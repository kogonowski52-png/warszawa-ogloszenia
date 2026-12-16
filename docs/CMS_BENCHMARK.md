# Pomiar redakcji

Skrypt measure-cms.php wymaga odizolowanej pustej bazy wu15_benchmark. Domyślna skala wynosi 100 tys. artykułów, 500 tys. rewizji, 100 tys. odbiorców i 500 tys. zdarzeń redakcyjnych i wysyłkowych. Zmienna WU15_BENCH_ROWS pozwala wykonać krótką próbę lokalną. Raport JSON podaje czasy z 24 powtórzeń i wolumen.

Próby wykonują wybór aktualności, odczyt wersji, wyszukiwanie pełnotekstowe, kalendarz, pulpit, zapis, harmonogram, planowanie kolejki, kontrolowany odczyt RSS i retencję. Symulowane odpowiedzi transportu mierzą kod importu i pracę MySQL. Rzeczywiste opóźnienie DNS, SMTP i zasoby AZ.pl mierzy próba wdrożeniowa.

Kontrola limitów 14.1 korzysta z odrębnych ścieżek złożonych indeksów. Łączenie identyfikatorów zleceń zachowuje jedno zliczenie po przypisaniu do konta. [Porównanie](AUDYT_ETAPU_15.md)

## Kontrola limitów w odtworzonym Cloud

Pomiar na MySQL 8.4.13 i PHP 8.4.28 objął 50 tys. kont, 50 tys. właścicieli gościnnych, 500 tys. ogłoszeń, 500 tys. zleceń i 250 tys. wygasłych tokenów. Dla kontroli limitów z 24 prób mediana wyniosła 21,758 ms, p95 53,192 ms, a maksimum 61,087 ms. Historyczny punkt odniesienia z CI Etapu 14.1 to p95 1772,558 ms. Oba pomiary mają tę samą skalę danych. Host i obciążenie w czasie prób wpływają na bezpośrednią porównywalność.

Dwie równoległe próby wykorzystania ostatniego miejsca dały jedną publikację. Dwie równoległe próby zakupu zwróciły to samo zamówienie. Raport zachowuje czasy pozostałych operacji, wartości retencji i wyniki obu prób współbieżności.

Pulpit używa oddzielnych sum dla redakcji i zakresu konkretnego autora. Suma wygasa po 15 sekundach. Ostatnie wpisy korzystają z zakresów już indeksowanych według stanu, a końcowe sortowanie obejmuje najwyżej 64 rekordy. Pomiar oddziela zimną i rozgrzaną pamięć podręczną.

## Pełna skala CMS w Cloud

MySQL 8.4.13 i PHP 8.4.28 działały w Cloud z limitem 4 vCPU. Zbiór obejmował 100 tys. artykułów, 500 tys. rewizji, 100 tys. subskrybentów, 500 tys. zdarzeń, 2 500 grafik, 120 kategorii i 500 tagów. Import zbioru trwał 56,52 s. Każda operacja ma 24 próby. W czasie pomiaru Cloud wykonywał też próby przeglądarkowe i migracyjne.

| Operacja | Mediana ms | p95 ms | Maksimum ms |
|---|---:|---:|---:|
| Lista aktualności | 1,996 | 2,403 | 67,038 |
| Odczyt artykułu | 2,865 | 4,650 | 4,984 |
| Wyszukiwanie | 82,669 | 128,420 | 206,759 |
| Kalendarz | 4,541 | 22,563 | 34,431 |
| Pulpit, zimna pamięć | 1439,201 | 1758,766 | 1897,542 |
| Pulpit, rozgrzana pamięć | 1320,543 | 2320,548 | 3350,089 |
| Zapis wersji | 32,499 | 53,433 | 90,446 |
| Publikacja z harmonogramu | 46,835 | 73,520 | 124,760 |
| Partia kolejki newslettera | 24,149 | 48,544 | 58,971 |
| Import RSS | 13,386 | 26,558 | 30,738 |
| Retencja | 19,197 | 54,527 | 73,551 |

Pomiary uruchamiane przez GitHub Actions dołączają własny cms-benchmark.json. Wynik obciążonego Cloud dokumentuje czasy pod współdzielonym obciążeniem. Pulpit nadal wymaga potwierdzenia czasu odpowiedzi przy ograniczeniach docelowego hostingu.

Powtórzenie przy mniejszym obciążeniu Cloud wykorzystało pełną skalę i 24 próby dla każdej operacji. Odczyt listy osiągnął p95 3,024 ms, wyszukiwanie 69,956 ms, zapis wersji 26,715 ms, a harmonogram 54,815 ms. Dla pulpitu p95 wyniósł 1347,669 ms z zimną pamięcią i 979,565 ms po jej rozgrzaniu. Powtórzenie zachowuje mediany i maksima w lokalnym benchmark-cms-final.json.
