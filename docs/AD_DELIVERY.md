# Dobór i emisja

Widok przesyła klucz i kontekst do doboru. Aplikacja grupuje wszystkie miejsca danej trasy i wykorzystuje jeden zestaw wyników w żądaniu. Odczytuje stan emisji, powierzchnie i blokady, wybiera uprawnione kampanie i pobiera zatwierdzone materiały zbiorczo. Rozliczone kampanie wymagają aktywnej rezerwacji oraz wykonania zamówienia, a kampania własna korzysta z bezpłatnej ścieżki.

Po sprawdzeniu kontekstu i budżetu dobór tworzy krótki zaszyfrowany bilet. Renderowanie, plik obrazu i zapis zdarzenia mają osobne reguły odczytu. Wygaśnięcie nie zależy od CRON. Błąd doboru pomija reklamę. Stan emisji i budżety są odczytywane na bieżąco z MySQL. Zmiana flagi w panelu jest widoczna przy kolejnym żądaniu. [Rotacja](AD_ROTATION.md)
