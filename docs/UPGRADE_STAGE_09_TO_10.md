# Aktualizacja Etapu 09 do 10 przez AZ.pl

Punktem wyjścia jest schemat Etapu 09 z dziewięcioma migracjami i pełna kopia danych. Zielona baza kodu to commit `cf454dfc519d68115a719c629a0ad743f863f996` z PR #8. Przygotuj osobne środowisko testowe z PHP 8.4 i MySQL 8.0.16+ albo 8.4.

1. Wstrzymaj zapisy w portalu i CRON. Pobierz przez FTPS kopię plików prywatnych i publicznych portalu oraz wykonaj eksport całej bazy w phpMyAdmin. Zachowaj prywatny klucz aplikacji, katalogi zdjęć i załączników oraz weryfikację sumy paczki.
2. Zaimportuj wyłącznie `upgrade-09-to-10.sql` w kopii bazy Etapu 09. Skontroluj obecność dziesięciu migracji, 14 definicji produktów i pustych rejestrów sprzedaży, płatności, dokumentów i profilu podatkowego. DDL MySQL zatwierdza się osobno, dlatego po przerwanym imporcie uruchom kolejną próbę na nowej kopii.
3. Prześlij przez FTPS nowy prywatny kod i nowe assety portalu. Zachowaj konfigurację `.env`, `storage` i odrębne dane serwisu głównego. Domenę i powiązanie katalogu publicznego zweryfikuj przez `/ogloszenia/`.
4. Sprawdź istniejące konta, ogłoszenia, firmy, zlecenia, oferty, granty, wiadomości i dane prywatne. Sprawdź sklep jako wyłączony, wejście do panelu finansowego z 2FA i uruchomienie istniejącego CRON.
5. Na podstawie wyników próby można odtworzyć pełny snapshot plików i bazy. Jeżeli rzeczywista sprzedaż kiedykolwiek była aktywna, rollback wymaga odrębnej procedury uzgodnienia.

[Instalacja](INSTALLATION_AZ_PL.md) · [Finansowe odtwarzanie](FINANCIAL_DISASTER_RECOVERY.md)
