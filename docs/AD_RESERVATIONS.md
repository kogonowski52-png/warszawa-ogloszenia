# Dostępność, blokady i rezerwacje

Kalendarz pokazuje każdy dzień wybranego miesiąca, okres i osobno dostępność rotacji oraz wyłączności. Warianty cen są widoczne w podsumowaniu kampanii. Rotacja pobiera jedną jednostkę pojemności na miejsce, wyłączność całą. Obowiązuje przedział [początek, koniec). Kategoriom, lokalizacjom i urządzeniom danego miejsca przypisano wspólną pojemność.

Transakcja blokuje wiersze powierzchni w kolejności rosnącej, odczytuje aktualne rezerwacje i sprawdza maksimum nakładania. Rezerwacja koszyka ma 15 minut w konfiguracji początkowej. System nie przedłuża jej przy odświeżeniu koszyka. Termin płatności jest najdalej równy końcowi rezerwacji. Porzucone rezerwacje są pomijane po TTL także bez CRON. Usunięcie pozycji zwalnia niezwiązane z zamówieniem miejsce. Weryfikacja opóźniona trafia do kolejki spraw finansowych. Nowy termin wymaga porozumienia i osobnego sprawdzenia dostępności. [Płatności i zwroty](AD_BILLING.md)
