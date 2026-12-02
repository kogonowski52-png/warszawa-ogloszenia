# Statystyki ogłoszeń

Na publicznej karcie zapisują się odsłony i przybliżony licznik unikalnych odbiorców. Zapis do ulubionych, odkrycie telefonu, kliknięcie linku telefonicznego i udostępnienie mają odrębne liczniki. Kliknięcie kontaktu wymaga wcześniejszego odkrycia telefonu w tej sesji. Udostępnienie jest zapisywane po powodzeniu operacji w przeglądarce. Wyniki opisują interakcje.

Zdarzenie po przejściu filtra przeglądarki, limitu i deduplikacji zwiększa agregat dzienny. Deduplikacja wykorzystuje krótkotrwałe klucze z haszami w cache. Surowe adresy IP pozostają poza tabelami statystyk. Dodanie do ulubionych przez gościa liczy się w chwili zapisu w sesji. Scalenie listy podczas logowania zachowuje ten sam wynik. CRON partiami agreguje popularność i usuwa dane dzienne starsze niż rok. Panel pokazuje wyniki właściciela i wykres ostatnich 30 dni. [Wyniki pomiarów](AUDYT_ETAPU_05.md)
