# Reklama i panel reklamodawcy

## Inwentarz i prezentacja

| Format | Powierzchnia | Warunki |
|---|---|---|
| 970 × 250 | Główna po pierwszym bloku ofert i duże widoki kategorii | Tylko przy pełnej dostępnej szerokości. Rezerwacja wysokości w układzie. |
| 728 × 90 | Śródsekcyjna i nad podporządkowanym blokiem wyników | Dobór po rzeczywistej szerokości kontenera. Oddzielny slot zastępczy na małych ekranach. |
| 300 × 250 | Panel boczny, po określonym bloku mobilnym | Priorytet poniżej głównej akcji, pamięć wymiarów i przerwa od przycisków. |
| 336 × 280 | Kolumna komercyjna i śródtreściowy blok poradników | Od wysokości i szerokości dostępnej w konkretnym widoku. |
| 300 × 600 | Desktopowy panel boczny poniżej części otwierającej | Wykluczyć zasłanianie treści i natrętny sticky. |
| 320 × 100 | Mobilny blok po sekcji lub wynikach | Tylko przy dostępnych 320 px. Umieścić z odstępem od nawigacji mobilnej. |
| Natywna | Między ogłoszeniami w określonym rytmie | Jawne „Reklama”, treść i interakcja rozpoznawalna, pole obrazu o stałych proporcjach. |

Slot rezerwuje wymiar przed odczytem reklamy. Komponent deklaruje dokładny format i breakpoint serwera lub stabilne reguły CSS. Brak fill ma przewidzianą neutralną powierzchnię, zastępstwo własne o tym samym rozmiarze albo slot pominięty już przy SSR. Późniejsze zdarzenie w trakcie nawigacji nie zmienia wysokości. Kreacja ma tekst alternatywny lub dostępny tekst identyfikujący reklamodawcę, politykę kontrastu i widoczny stan fokusu.

## Operacje reklamodawcy

1. Samodzielna rejestracja i weryfikacja kontaktu/firmy oraz regulaminu. Konto organizacji z rolą zakupu, wgrywania i przeglądania raportów.
2. Wybór urządzenia, formatu, kategorii i lokalizacji, okresu lub limitu, podgląd ceny i kalendarza. Wypełnienie slotów liczone dla właściwego koszyka czasu i pojemności. Do checkout tworzy się krótką rezerwację.
3. Zakup używa zamówienia i zweryfikowanego zdarzenia PSP. Overbooking blokuje InnoDB. Wygasający hold jest weryfikowany również przy sprzedaży. Gdy opłata potwierdzi się po utracie miejsca, ścieżka uzgodnienia daje ponowny termin lub zwrot wg zasad.
4. Upload obrazu lub dozwolonego materiału, walidacja formatu i adresu docelowego, podgląd w slotach i moderacja. Zakaz wgranego skryptu, zagnieżdżonego HTML i dowolnych trackujących pikseli. Kliknięcie może użyć wewnętrznego kontrolowanego przekierowania do zatwierdzonego HTTPS bez możliwości podania celu w żądaniu.
5. Emisja po opłaceniu, zatwierdzeniu, zakresie dat i spełnieniu polityki kontekstu. Harmonogram usuwa zakończone alokacje. Odczyt weryfikuje przedziały i limit, a opóźnienie CRON nie przedłuża emisji.
6. Raport z filtrami, zakresem, CTR, widocznymi wyświetleniami, kliknięciami, korektami ruchu i informacją o czasie agregacji. Dostępny bezpieczny CSV, dokumenty finansowe i rozliczenia przy odrzuceniu.

## Silnik emisji

Dobierz aktywne rezerwacje dla placement, daty, urządzenia, kategorii i lokalizacji. Do kandydata zastosuj politykę treści strony, uprawnień, zgód oraz limitu. Rotacja ważona i pacing ograniczają dominację jednego klienta. Płacący reklamodawca nie uzyskuje emisji w niezgodnym kontekście. Po wyczerpaniu wybierz kampanię własną, dopuszczony AdSense albo przewidziany brak emisji. W kluczu cache uwzględnić zakres kontekstu, decyzję o zgodzie i wersję polityki.

Egzekwowanie cap rozdziela rezerwację uprawnienia do emisji od uznania zdarzenia za widoczne wyświetlenie. Serwowanie rozlicza próbę ekspozycji atomowo w krótkiej puli, po osiągnięciu limitu usuwa kandydata. Definicję widoczności zachować wraz z raportem, np. 50% przez 1 s po zatwierdzeniu produktu. Korygowanie ruchu nieważnego na oddzielnych zdarzeniach. Zaakceptowane kliknięcia / uznane wyświetlenia × 100% daje CTR, a zero mianownika pokazuje brak wartości. Bez generowania statystyk zastępczych.

## Google AdSense i zgody

Domyślnie wyłączony. Ładuj skrypt dopiero po wyniku sprawdzenia widoku, kategorii, aktywnego trybu i obsługi zgód. Wymogi CMP i zasad dostawcy zweryfikować dla Polski i odbiorców z EOG. Wyłączenie lub wycofanie zgody blokuje kolejne ładowania, zgodnie z umową i bieżącą konfiguracją. Niezatwierdzona treść, profile prywatne, strony ryzyka, wyniki bez dopuszczenia, administracja, instalacja, płatności i wiadomości wyłączone. Brak zachęt do klikania, etykiety, przestrzeń wokół nawigacji, osobna analityka ruchu nieważnego i możliwość natychmiastowego wyłączenia. [Zasady programu AdSense](https://support.google.com/adsense/answer/48182) · [Wymagania CMP](https://support.google.com/adsense/answer/13554116)

### Próby przed aktywacją AdSense

| Stan | Oczekiwanie |
|---|---|
| Brak decyzji, odmowa lub niedostępna CMP | Widok pozostaje działający. Moduł nie ładuje tagu AdSense. Reguła zastępstwa zachowuje wymiar slotu. |
| Zgoda i zatwierdzony kontekst | Skrypt uruchamia się zgodnie z polityką dostawcy, w zweryfikowanym slocie. Żądania analityczne mają osobną kontrolę zgód. |
| Zgoda cofnięta w bieżącym widoku | Portal przerywa kolejne ładowania, usuwa możliwość ponownego wypełnienia i obsługuje istniejącą kreację zgodnie z zachowaniem zatwierdzonej CMP. |
| Treść wycofana, ograniczona albo wstępna moderacja | Żądanie reklamy zablokowane także po odczycie cache. Weryfikacja obejmuje zmianę polityki i statusu w trakcie emisji. |
| Brak wypełnienia, błąd CSP lub globalne wyłączenie | Oferta pozostaje czytelna, geometria treści stabilna. Operator widzi stan i potwierdza w audycie zadziałanie przełącznika. |

Zapisać typy zgód wymagane dla wybranego wdrożenia w Polsce, identyfikator zatwierdzonej CMP, wersję polityk, listę dozwolonych tras i dowód wyłączenia. Rekordy własnej reklamy mierzyć osobno od przychodu i danych dostawcy.
