# Rejestr, agregacja i pomiar finansowy

ad_events przechowuje zdarzenia, wymiary, koszt, jednostki i kwalifikację. ad_daily przechowuje projekcję według dnia warszawskiego, kampanii, kreacji, miejsca, urządzenia, kategorii i lokalizacji. Przetwarzanie oznacza zdarzenia jako ujęte w tej samej transakcji, w której zwiększa agregat. Zdarzenie utworzone poza kolejnością ID pozostaje widoczne dla zapytania o wpisy oczekujące.

Odbudowa reklam wznawia się w osobnej generacji. Publikowana generacja pozostaje dostępna, a proces przełącza wskaźnik po zakończeniu. W finansach batch do 400 wierszy przesuwa kursory dla zamówień, opłat, zwrotów i uzgodnień. Dzienny zapis kwot i pozycji jest atomowy. Przy odbudowie panel odczytuje dotychczasową generację z podaną granicą okresu. Zmiana rewizji dnia powoduje ponowne przeliczenie jego części. [Pomiar](AD_BENCHMARK.md)
