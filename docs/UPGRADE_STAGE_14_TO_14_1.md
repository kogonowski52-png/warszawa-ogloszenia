# Aktualizacja Etapu 14 FIX do Etapu 14.1

1. Sprawdź w phpMyAdmin znacznik `2026_12_14_000015_complete_portal_administration` oraz profil w `portal_installation`. Każdą instalację aktualizuj oddzielnie. Włącz tryb konserwacji i zatrzymaj wykonywanie CRON.
2. Wyeksportuj bazę z danymi i strukturą oraz pobierz kopię katalogów prywatnych i publicznych przez FTPS. Sprawdź odtwarzanie na odrębnej kopii. Zachowaj `.env`, klucz szyfrowania i mapowanie prywatnego katalogu każdej instalacji.
3. Zweryfikuj sumę SHA-256 paczki oraz `SHA256SUMS` po rozpakowaniu. Wypróbuj `sql/upgrade-14-fix-to-14-1.sql` na kopii roboczej. DDL MySQL zatwierdza zmiany etapami, a dodawanie indeksów i kontrola ograniczeń mogą zająć czas proporcjonalny do tabel.
4. W phpMyAdmin wybierz właściwą bazę i zaimportuj ten sam plik aktualizacji. Wynik powinien zawierać 16 znaczników migracji i tabelę `guest_publication_settings` z jednym rekordem.
5. Prześlij pliki prywatne oraz pliki z `public_html/ogloszenia/` do publicznego katalogu danego profilu. Dla Ostrołęki pliki publiczne trafiają do katalogu głównego jej własnego hosta. Zachowaj ustawienia ścieżek z instrukcji AZ.pl. Wyczyść cache aplikacji zgodnie z instrukcją hostingu.
6. Zweryfikuj istniejące konta, widoczne ogłoszenia, zlecenia, dokumenty i sumy finansowe. Otwórz formularz bez konta i sprawdź wiadomość potwierdzającą na kontrolowanym adresie. Zweryfikuj prywatność sesji i aktywne parametry ustawień. Wznów CRON oraz dostęp po odbiorze.

Stare szkice zleceń z `guest_digest` pozostają szkicami przeglądarkowymi. Wiersze kont, opłacone cykle, zamówienia i migawki faktur zachowują identyfikatory oraz powiązania. Dla nowych baz użyj osobnych plików `install.sql` i `install-ostroleka.sql`.

W razie przerwania importu przywróć bazę oraz pliki z tej samej kopii sprzed aktualizacji. Przed przywróceniem po ponownym otwarciu portalu zachowaj dodatkową kopię bieżących operacji i uzgodnij ich rozliczenie. Kolejnego importu dokonaj po ustaleniu przyczyny przerwania.

[Instalacja AZ.pl](INSTALLATION_AZ_PL.md) · [Kopie i odtwarzanie](BACKUP_AND_RECOVERY.md)
