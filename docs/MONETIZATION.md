# Monetyzacja i uprawnienia

| Produkt | Jednostka i reguły | Skutek |
|---|---|---|
| Darmowa publikacja | Limit równoczesny i/lub licznik w cyklu zależnym od kategorii i rodzaju konta | Zarezerwowanie miejsca przy zatwierdzeniu publikacji. Zwolnienie według reguły kategorii. |
| Publikacja płatna i kategoria płatna | Oferta, liczba dni i dopuszczona kategoria | Jedna publikacja lub odnowienie w zakresie pozycji zamówienia. Warunek moderacji nadal obowiązuje. |
| Podbicie | Liczba akcjonowań i cooldown | Aktualizacja rankingu w dozwolonym sortowaniu, historia i ochrona przed masowym podbijaniem. |
| Wyróżnienie | Termin i kategoria | Dodatkowa oprawa z oznaczeniem „Promowane”. [Kierunki UI](DESIGN_SYSTEM.md) |
| Strona główna i kategoria | Slot, termin, kwalifikacja, limit ekspozycji | Osobne miejsca filtrowane po stanie oferty i czasie. Domyślne sortowania respektują jawny udział promocji. |
| Pakiet ogłoszeń i promocji | Liczba jednostek, zakres i ważność | Księga przyznań i zużyć. Konsumpcja atomowa, uprawnienie przywracane według wersji zasad. |
| Abonament i profil Premium | Miesiąc lub rok, limity, plan i okres opłacony | Korzyści tylko w aktywnym okresie. Zmiana planu, koniec cyklu, rezygnacja i nieudane odnowienie z historii. Płatności cykliczne tylko po zatwierdzeniu przez PSP i użytkownika. |
| Rabat | Kwota lub procent, max, termin, segment, produkt, jedno lub wiele użyć | Walidacja i rezerwacja zastosowania w zamówieniu. Zniżka wyliczająca brutto i podatki deterministycznie, bez kwoty ujemnej. |
| Polecenie | Nagroda po zweryfikowanym warunku, wersja programu i TTL | Jedna nagroda na stronę i zdarzenie, blokada samopolecenia i refund fraud, wycofanie w razie anulowania źródła według zasad. |
| Sprzedaż reklamy | Format, okres lub limit wyświetleń, targetowanie | Zarezerwowany inwentarz, emisja po opłaceniu i moderacji. [Moduł reklamowy](ADVERTISING.md) |
| AdSense | Dozwolone strony i zgody | Rozliczenie według raportów dostawcy, jawne odrębne źródło przychodu. |
| Artykuł sponsorowany | Zlecenie redakcyjne i termin, zakres promocji | Komercyjna etykieta, jawny reklamodawca i odpowiedni atrybut linków. |

## Zmiana taryf i okresów

Administrator konfiguruje produkty, cenniki, walutę PLN, daty, okresy ważności, kategorie i segmenty, limity, pakiety, reguły promocji oraz rabaty. Dostęp obejmuje wersję roboczą, walidację, podgląd rozliczenia, akceptację, zaplanowaną aktywację i wycofanie. Wersje cen mają niepokrywające się przedziały dla pary produktu i zakresu. Operacje zapisują audyt i rolę finansową zatwierdzającą. Warunki sprzedaży oraz informacja o obniżkach podlegają weryfikacji prawnej.

Checkout utrwala przypisane wersje, kwoty przed i po rabacie, VAT, opłaty, okres, SKU, ID obiektu i stan rabatu. Niezapłacona rezerwacja wygasa. Po opłaceniu aktywacja uwzględnia termin i moderację. Zmiana późniejszego cennika nie zmienia historii rachunku ani już zakupionego świadczenia. Jeżeli polityka blokuje cofnięcie już wykorzystanej promocji, zwrot przechodzi decyzję operatora i księgowości. [Płatności](PAYMENTS.md)

## Kontrole i sprawozdania

- Pobranie limitu i utworzenie publikacji są w transakcji z blokadą licznika. Księga ruchów umożliwia kontrolę pozostałych jednostek, okresów i cofnięć.
- Promowanie w przestrzeni płatnej ma oznaczenie i warunki kwalifikacji. Zapytanie wyklucza ukryte, wygasłe, sprzedane lub zawieszone rekordy odpowiednio do polityki dostępności.
- Przychód i zwroty opierają się na księdze potwierdzonych płatności, zużycie na księdze uprawnień, a zamówienia nieopłacone są osobną metryką. Eksport ma okres oraz identyfikatory źródłowe. [Role i raporty](ADMIN_PANEL.md)
