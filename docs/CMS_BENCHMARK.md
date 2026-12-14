# Pomiar redakcji

Skrypt measure-cms.php wymaga odizolowanej pustej bazy wu15_benchmark. Domyślna skala wynosi 100 tys. artykułów, 500 tys. rewizji, 100 tys. odbiorców i 500 tys. zdarzeń redakcyjnych i wysyłkowych. Zmienna WU15_BENCH_ROWS pozwala wykonać krótką próbę lokalną. Raport JSON podaje czasy z 24 powtórzeń i wolumen.

Próby wykonują wybór aktualności, odczyt wersji, wyszukiwanie pełnotekstowe, kalendarz, pulpit, zapis, harmonogram, planowanie kolejki, kontrolowany odczyt RSS i retencję. Symulowane odpowiedzi transportu mierzą kod importu i pracę MySQL. Rzeczywiste opóźnienie DNS, SMTP i zasoby AZ.pl mierzy próba wdrożeniowa.

Kontrola limitów 14.1 korzysta z odrębnych ścieżek złożonych indeksów. Łączenie identyfikatorów zleceń zachowuje jedno zliczenie po przypisaniu do konta. [Porównanie](AUDYT_ETAPU_15.md)
