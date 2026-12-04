# System reklamowy Warszawa Usługi

Etap 12 dodaje bezpośrednią sprzedaż banerów, kampanie rotacyjne i wyłączne, pakiety widocznych wyświetleń, przedpłacony CPM oraz kampanie własne. Publiczna oferta znajduje się pod /ogloszenia/reklama/. Panel konta działa pod /ogloszenia/konto/reklamy/, a administracja pod /ogloszenia/admin/reklamy/. Rozliczenia przechodzą przez istniejący koszyk, faktury i zwroty.

- [Architektura i ERD](ADVERTISING_ARCHITECTURE.md)
- [Powierzchnie](AD_PLACEMENTS.md) · [formaty](AD_FORMATS.md) · [ceny](AD_PRICING.md) · [rezerwacje](AD_RESERVATIONS.md)
- [Panel](ADVERTISER_PANEL.md) · [kampanie](AD_CAMPAIGNS.md) · [kreacje](AD_CREATIVES.md) · [moderacja](AD_MODERATION.md)
- [Targetowanie](AD_TARGETING.md) · [emisja](AD_DELIVERY.md) · [rotacja](AD_ROTATION.md) · [budżety](AD_BUDGETS.md)
- [Wyświetlenia](AD_IMPRESSIONS.md) · [kliknięcia](AD_CLICKS.md) · [nieważny ruch](AD_INVALID_TRAFFIC.md) · [raporty](AD_REPORTING.md)
- [Prywatność](AD_PRIVACY.md) · [finanse](AD_BILLING.md) · [aktualizacja](UPGRADE_STAGE_11_TO_12.md) · [audyt](AUDYT_ETAPU_12.md)

Domyślna konfiguracja zawiera osiem formatów i 29 wpisów inwentarza, w tym 25 miejsc w publicznych widokach i cztery wyłączone wpisy CMS. Emisję otwiera jednocześnie flaga środowiskowa PORTAL_ADVERTISING i przełącznik bazy ad_settings.enabled. Sprzedaż wymaga odpowiedniej flagi i trybu SANDBOX lub AUTOMATED_TEST. Stan początkowy sprzedaży, emisji, płatności i integracji reklam zewnętrznych jest wyłączony. [AZ.pl](HOSTING_AZ_PL.md) [Warunki produkcji](PRODUCTION_PAYMENT_CHECKLIST.md)

Panel moderacji zawiera briefy artykułów sponsorowanych, decyzje redakcji, przypisanie materiału i planowany termin. Produkt pozostaje w szkicu do integracji CMS.
