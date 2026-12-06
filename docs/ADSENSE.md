# AdSense

Etap 13 obsługuje ręczne jednostki w 25 publicznych powierzchniach. Nowa instalacja i aktualizacja zapisują tryb wyłączony, bez danych wydawcy i bez aktywnych jednostek. Automatyczne reklamy pozostają wyłączone w koncie Google. Portal wstawia tylko jednostki przypisane do konkretnych miejsc.

## Przygotowanie emisji

1. W panelu **AdSense i CMP** wpisz identyfikator wydawcy w postaci `pub-…` i dodaj numery ręcznych jednostek. Każda powierzchnia respektuje dostępne urządzenia, stan miejsca oraz czasy wyłączeń ze wspólnego inwentarza.
2. Dopuść wybrane trasy i kategorie. Jawna blokada kategorii nadrzędnej obejmuje jej podkategorie. Szczegóły ogłoszenia, firmy i zlecenia wymagają decyzji dla aktualnej publicznej wersji. Po zmianie wersji wracają do oceny.
3. Pobierz wpis ads.txt z panelu. Dopisz go do istniejącego pliku `ads.txt` w katalogu głównym domeny. Sprawdź publiczną odpowiedź pod `https://warszawa-uslugi.pl/ads.txt` i stan odczytu w koncie AdSense. Instalator portalu pracuje w `/ogloszenia/`.
4. Sprawdź konfigurację dostawcy CMP i prawną treść zgód. Wersja lokalna używa miejsca testowego bez żądania do Google. [CMP](CMP.md)
5. Przed osobnym odbiorem LIVE sprawdź stan konta oraz domeny w Google. Emisja potrzebuje osobnej zgody właściciela, konfiguracji `PORTAL_ADSENSE_LIVE_APPROVED`, dokładnego hosta HTTPS, certyfikowanego CMP i ustawienia LIVE w panelu. Zatrzymanie emisji ustawieniem **Wyłączona** obejmuje także oczekujące żądania o kwalifikację ze starych kart.

Bezpośrednia płatna kampania ma pierwszeństwo. Aktywna opłacona rezerwacja chroni powierzchnię także wtedy, gdy własna kampania chwilowo nie dostarcza kreacji. Po rezerwacjach kolejność kampanii własnej i AdSense jest konfigurowalna. Brak wypełnienia lub niedostępność Google zachowują miejsce i pokazują dostępny fallback. Zewnętrzny skrypt jest ładowany w kwalifikujących się widokach, po wymaganych preferencjach, sygnale CMP i wejściu miejsca w widoczny obszar. Na jedną stronę przypadają najwyżej trzy próby. Boty, prefetch, sygnały DNT i GPC oraz widoki prywatne pozostają poza emisją.

## Raporty

W panelu pobierzesz raport dzienny z AdSense Management API v2 albo zaimportujesz UTF-8 CSV z kolumnami DATE,IMPRESSIONS,CLICKS,ESTIMATED_EARNINGS, kropką dziesiętną i datą RRRR-MM-DD. Ustaw walutę źródła. Powtórzenie importu aktualizuje ujęcie dla wydawcy, dnia i waluty. Raporty szacunkowe Google i rozliczenia własne mają odrębne tabele i zakresy uprawnień.

Do API użyj OAuth z zakresem `https://www.googleapis.com/auth/adsense.readonly` i wartościami `PORTAL_ADSENSE_OAUTH_CLIENT_ID`, `PORTAL_ADSENSE_OAUTH_CLIENT_SECRET` oraz `PORTAL_ADSENSE_OAUTH_REFRESH_TOKEN` podanymi w prywatnym środowisku PHP. Raport używa strefy konta Google. Limit importu to 366 dni. Panel raportuje brak konfiguracji i błędy API bez wypisywania odpowiedzi z danymi uwierzytelniającymi. [Kontrakt Google API](https://github.com/googleapis/google-api-go-client/blob/main/adsense/v2/adsense-api.json) · [Raporty Google](https://developers.google.com/adsense/management/reference/rest/v2/accounts.reports/generate)

## Pakiety i retencja

Operator reklam może zdefiniować nowy SKU kampanii z promocjami ogłoszeń, promocjami firmy, okresem PRO lub ich połączeniem. Promocje przyznaje rozliczone zamówienie z potwierdzoną rezerwacją. Jednostki promują przez siedem dni i są dostępne do wykorzystania przez 90 dni w odpowiednim portfelu. Pełny zwrot unieważnia zdolne do wykorzystania świadczenia powiązane z zamówieniem. Sprzedaż produkcyjna pozostaje wyłączona.

Krótkie przebiegi CRON anonimizują identyfikatory pomiarowe po siedmiu dniach. Po okresie retencji kompresują przetworzone zdarzenia nieodpłatnych kampanii własnych pozbawionych zamówienia do trwałych agregatów. Rozliczenia i zapis płatnych zdarzeń zachowują źródło korekt. Odbudowa raportu składa się z archiwum i pozostałego rejestru. Panel wyświetla szacunkowy rozmiar tabel i indeksów. Fizyczne miejsce po usunięciu wierszy może być wewnętrznie dostępne dla InnoDB przed jego zwróceniem systemowi operacyjnemu.

[Wymagania certyfikowanego CMP Google](https://support.google.com/adsense/answer/13554116) · [Jednostki reklamowe Google](https://support.google.com/adsense/answer/9183362) · [ads.txt](https://support.google.com/adsense/answer/7532444)
