# Inwentarz powierzchni reklamowych

Stabilne identyfikatory źródłowo definiuje 12-advertising-seed.sql. Model przechowuje etykietę, powierzchnię, dozwolone formaty i urządzenia, pojemność, stan emisji, rezerwacji i kampanii własnych. Zmianę pojemności lub zawężenie kontraktu blokują istniejące aktualne rezerwacje. Przełącznik emisji działa także przy aktywnym cache konfiguracji. Przedziały blokad są audytowane.

Konfigurację edytuje administracja z uprawnieniem advertising.inventory. Format i urządzenie to część kontraktu powierzchni. Wpisy CMS mają zarezerwowane klucze i wymagają osobnego publicznego widoku przed emisją. Spis zawiera rzeczywiste lokalizacje w widokach. [Powierzchnie](AD_PLACEMENTS.md)
