# Aktualizacja Etapu 04 do Etapu 05

1. Na odizolowanej kopii zweryfikuj cztery migracje Etapu 04, PHP 8.4, MySQL 8.0+ oraz aktualną konfigurację. Zrób spójną kopię bazy, prywatnego `.env`, plików i mediów. Zachowaj `APP_KEY`.
2. W kontrolowanym oknie zatrzymaj zapisy i CRON tego portalu. Prześlij nowy kod do przygotowanego katalogu wydania oraz pliki publiczne do dedykowanego podkatalogu.
3. W phpMyAdmin wykonaj `sql/upgrade-04-to-05.sql` na bazie Etapu 04. Potwierdź pięć wpisów migracji. Porównaj profile, firmy, role, uprawnienia, sesje, ustawienia i ogłoszenia z kopią.
4. Przełącz kod, zachowując prywatny storage i pliki obecnej strony głównej domeny. Sprawdź HTTPS, aktywną sesję, upload, przegląd oferty, moderację i pojedynczy przebieg CRON. Dopiero po próbie wznów przetwarzanie i zapisy.
5. Przy przerwanym imporcie zatrzymaj ruch. MySQL zatwierdza DDL niezależnie od dalszych instrukcji. Odtwórz zweryfikowaną kopię bazy i odpowiadające jej pliki Etapu 04. Uzgodnij zmiany wykonane po kopii przed wznowieniem ruchu.

CI wykonuje czysty import i aktualizację MySQL 8.0 oraz 8.4. Czysta instalacja korzysta z osobnego `sql/install.sql` dla pustej bazy. [Instalacja](INSTALLATION_AZ_PL.md) · [CRON](LISTING_LIFECYCLE.md)
