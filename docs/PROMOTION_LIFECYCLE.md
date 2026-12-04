# Harmonogram i rozliczanie promocji

| Stan | Skutek |
|---|---|
| Oczekuje na płatność | Stan powiązanego zamówienia. Emisja jeszcze nie istnieje. |
| Oczekuje na dostępność | Zakup jest zarejestrowany. Portal czeka na zatwierdzoną publiczną ofertę. |
| Zaplanowana | CRON uruchamia emisję po ponownej kwalifikacji. |
| Aktywna | Czas i aktualna dostępność są sprawdzane przy każdym odczycie. |
| Wstrzymana | Minutnik zachowuje pozostały czas. Administrator może wstrzymać ręcznie. |
| Zakończona | Odczyt przestaje emitować po terminie. CRON usuwa projekcję i zapisuje stan. |
| Anulowana, do rozliczenia lub zwrócona | Niewykonana część może zostać wznowiona po przywróceniu kwalifikacji albo rozpatrzona w zamówieniu. |

Okresy na tej samej powierzchni i zasobie są kolejkowane. Rozłączne powierzchnie mogą działać równocześnie. Otwarte zamówienie tej samej promocji blokuje przypadkowe ponowienie zakupu. Pauza, sprzedaż, ponowna moderacja i blokada od razu wpływają na odczyt. Trwałe wyłączenie przed końcem przechodzi rozliczenie. Zwrot pełny zatrzymuje dostarczone promocje z danego zakupu. Zwrot częściowy wymaga ustalenia pozycji i zużytego czasu.

CRON przetwarza partię do 24 wierszy. Sprawdzenie czasu ważności przy odczycie ukrywa zakończoną emisję również przy opóźnieniu kolejki. Operacje administracyjne zapisują aktora, powód i poprzedni stan.
