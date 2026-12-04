# Monetyzacja Warszawa Usługi

Publiczny cennik działa pod `/ogloszenia/cennik/`. Portal korzysta z jednego koszyka, jednej księgi zamówień, podpisanych powiadomień operatora i istniejącego wystawiania dokumentów. Wersja produktu, cena, VAT, zakres uprawnienia i dane rozliczeń są częścią zapisu zamówienia.

Po potwierdzeniu płatności zadanie bazodanowe realizuje wszystkie składniki zamówienia we wspólnej transakcji. Koszyk samodzielnie nie przyznaje uprawnień. Dopuszczone kupony bezpłatne przechodzą odrębną autoryzację zerowego zamówienia z Etapu 10. Ceny produkcyjne wymagają zatwierdzenia. Czysta instalacja zawiera szkice produktów bez cen i zakupów.

- [Płatna publikacja](PAID_PUBLICATION.md)
- [Pakiety ogłoszeń i dodatkowych zdjęć](LISTING_PACKAGES.md)
- [Promocje i miejsca emisji](PROMOTIONS.md)
- [Abonament firmowy](SUBSCRIPTIONS.md)
- [Zestawy](PRODUCT_BUNDLES.md)
- [Rozliczenia i raporty](MONETIZATION_REPORTS.md)
- [Zmiana wersji na AZ.pl](UPGRADE_STAGE_10_TO_11.md)

| Operacja | Skutek księgowy i funkcjonalny |
|---|---|
| Zakup publikacji lub odnowienia | Uprawnienie tylko do wybranego ogłoszenia. Publikacja podlega moderacji. |
| Pula publikacji | Jednostki zakresu konta, kategorii albo firmy mają rejestr wykorzystania. |
| Promocja | Liczy się kwalifikacja, czas emisji i limit miejsc. |
| Abonament | Kolejny opłacony okres otrzymuje własne okno i obowiązujące limity. |
| Rabat | Cena brutto i VAT liczone są na pozycjach po rabacie, z wersją kuponu i historią użycia. |
| Polecenie | Nagroda zależy od przypisanej płatności i rozrachunku, po spełnieniu programu. |

Przygotowany kontrakt miejsc reklam i ich kontekstu zachowuje kompatybilność z planem przyszłych kampanii, AdSense i artykułów sponsorowanych. Te pozycje pozostają wyłączone w katalogu. [Plan reklam](ADVERTISING.md)
