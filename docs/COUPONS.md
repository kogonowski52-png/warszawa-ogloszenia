# Kupony i rezerwacje

Panel zapisuje procent w punktach bazowych, kwotę w groszach albo darmowy produkt. Można ograniczyć program do SKU, kategorii, typu konta, listy wybranych kont i wykluczyć konkretne produkty. Warunki obejmują daty, minimalny koszyk, maksymalny rabat, łączny limit i limit na nabywcę.

Przed złożeniem zamówienia kody są normalizowane oraz blokowane w stałej kolejności. Rezerwacja i zamówienie zapisują się w tej samej transakcji. Koszyk może przyjąć kilka kodów, gdy wszystkie zezwalają na łączenie. Kwota produktu po rabacie ma dolną granicę zero. Przy rozliczeniu kupon zmienia stan na wykorzystany, a po wygaśnięciu nieopłaconego zamówienia może zostać zwolniony. Późna wpłata po zwolnieniu trafia do uzgodnienia.

Zamówienie zerowe ma osobne zdarzenie audytu, grant i potwierdzenie zamówienia. Tabela transakcji operatora pozostaje pusta dla tego zamówienia.

[Ceny i prezentacja promocji](PRICING.md)
