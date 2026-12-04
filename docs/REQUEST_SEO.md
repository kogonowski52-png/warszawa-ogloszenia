# SEO zleceń

Giełda ma osobne adresy dla kategorii, lokalizacji, połączenia kategorii z miejscem i szczegółów zlecenia. Szczegół używa tytułu w adresie oraz stabilnego ULID. Zmiana tekstu adresu prowadzi na kanoniczny URL przez HTTP 301. Katalog wykorzystuje przekierowania Etapu 06 dla zmienionych slugów kategorii i miejsc.

Szablony renderują title, opis, canonical, Open Graph i ścieżkę nawigacyjną. `sitemap-zlecen.xml` zawiera tylko aktywne publiczne zlecenia oraz strony odpowiadające istniejącym publikacjom. Pusta strona, wielostronicowy widok wyników i warianty filtrowane mają `noindex`. Publikacja zleceń usługowych nie używa markupu ofert zatrudnienia.

Mapę i SEO można włączyć zgodnie z konfiguracją portalu. Sloty `jobs-home-inline`, `jobs-results-inline`, `jobs-category-inline`, `jobs-location-inline`, `jobs-detail-inline` i `jobs-business-overview` korzystają z komponentu reklamowego Etapu 08. We wstępnej konfiguracji nie renderują powierzchni bez kampanii.
