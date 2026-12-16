# Architektura CMS

Moduł redakcji korzysta z istniejącej instalacji, kont, uprawnień, audytu, biblioteki grafik i CRON. Profil, baza, klucze, sesje i prywatne pliki wynikają z konfiguracji danej instalacji. Publiczne trasy używają generatora adresów Laravel dla katalogu głównego i podkatalogu.

Szkic ma numer bieżącej wersji. Niezmienne migawki przechowują treść, metadane, powiązania i pochodzenie. Publiczne odczyty zaczynają się od projekcji zatwierdzonej wersji i widocznej kategorii. Zmiana szkicu zachowuje ostatnią projekcję. Grafiki mają powiązania z wersjami, więc biblioteka może rozpoznać wykorzystanie także w historii.

[Model danych](DATABASE.md#etap-15--redakcja) · [Obieg](EDITORIAL_WORKFLOW.md) · [Macierz](STAGE_15_ACCEPTANCE_MATRIX.md)
