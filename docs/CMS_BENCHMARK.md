# Pomiar redakcji

Skrypt measure-cms.php wymaga odizolowanej pustej bazy wu15_benchmark. Domyślna skala wynosi 100 tys. artykułów, 500 tys. rewizji, 100 tys. odbiorców i 500 tys. zdarzeń redakcyjnych i wysyłkowych. Zmienna WU15_BENCH_ROWS pozwala wykonać krótką próbę lokalną. Raport JSON podaje czasy z 24 powtórzeń i wolumen.

Próby wykonują wybór aktualności, odczyt wersji, wyszukiwanie pełnotekstowe, kalendarz, pulpit, zapis, harmonogram, planowanie kolejki, kontrolowany odczyt RSS i retencję. Symulowane odpowiedzi transportu mierzą kod importu i pracę MySQL. Rzeczywiste opóźnienie DNS, SMTP i zasoby AZ.pl mierzy próba wdrożeniowa.

Kontrola limitów 14.1 korzysta z odrębnych ścieżek złożonych indeksów. Łączenie identyfikatorów zleceń zachowuje jedno zliczenie po przypisaniu do konta. [Porównanie](AUDYT_ETAPU_15.md)

## Kontrola limitów w odtworzonym Cloud

Pomiar na MySQL 8.4.13 i PHP 8.4.28 objął 50 tys. kont, 50 tys. właścicieli gościnnych, 500 tys. ogłoszeń, 500 tys. zleceń i 250 tys. wygasłych tokenów. Dla kontroli limitów z 24 prób mediana wyniosła 21,758 ms, p95 53,192 ms, a maksimum 61,087 ms. Historyczny punkt odniesienia z CI Etapu 14.1 to p95 1772,558 ms. Oba pomiary mają tę samą skalę danych. Host i obciążenie w czasie prób wpływają na bezpośrednią porównywalność.

Dwie równoległe próby wykorzystania ostatniego miejsca dały jedną publikację. Dwie równoległe próby zakupu zwróciły to samo zamówienie. Raport zachowuje czasy pozostałych operacji, wartości retencji i wyniki obu prób współbieżności.

Pulpit używa oddzielnych sum dla redakcji i zakresu konkretnego autora. Suma wygasa po 15 sekundach. Ostatnie wpisy korzystają z zakresów już indeksowanych według stanu, a końcowe sortowanie obejmuje najwyżej 64 rekordy. Pomiar oddziela zimną i rozgrzaną pamięć podręczną.
