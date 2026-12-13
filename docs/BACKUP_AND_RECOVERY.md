# Kopie zapasowe i odtwarzanie

W panelu **System → Kopie zapasowe** zarejestruj zweryfikowaną kopię bazy, plików lub całej instalacji. Wpis zawiera zakres, rozmiar, datę kopii, datę kontroli oraz sumę SHA-256. Sam eksport, pliki i zaszyfrowane archiwa przechowuj poza katalogiem publicznym. Panel zapisuje potwierdzenie operatora. Dostęp do plików ustala operator kopii.

1. Zabezpiecz pełny eksport MySQL w phpMyAdmin. Skopiuj pliki publiczne, prywatne, konfigurację i media przez FTPS.
2. Sprawdź SHA-256 po pobraniu i po skopiowaniu do miejsca przechowania. Przyjmij okres retencji z polityki operatora oraz wymagań rozliczeniowych.
3. Próbę odtworzenia wykonaj w odseparowanym środowisku. Sprawdź użytkowników, media, historię zamówień, faktur, zwrotów, zapisane uprawnienia i kampanie.
4. Przed produkcyjnym odtworzeniem uzgodnij transakcje, zdarzenia operatorów i webhooki z okresu po wykonaniu kopii. Użyj [procedury aktualizacji](UPGRADE_STAGE_13_TO_14.md) i uzyskaj zgodę operatora na przełączenie.

Rejestr działa na hostingu z phpMyAdmin i FTPS. Automatyczny zrzut bazy wymaga potwierdzenia możliwości docelowego konta.
