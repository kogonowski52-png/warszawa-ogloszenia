# Biblioteka komponentów D

Przykłady na żywo są w `/ogloszenia/concept-d/index.html?widok=komponenty`. Reguły w `design.css` i renderery w `ui.js` obowiązują dla wszystkich widoków D.

| Element | Kontrakt |
|---|---|
| Kolory | `--ink` #10233F, `--blue` #2458E6, `--red` #DC263D, `--canvas` #F4F6F9, `--paper` #FFFFFF. Muted #46566D. Sukces #146C44, ostrzeżenie #74510D, błąd #A22538 z jasnymi tłami semantycznymi. |
| Typografia | Lokalny Manrope variable w Latin i Latin Extended. Tekst 15 px, tytuły responsywne, mniejsze metadane. Ceny PLN z grupowaniem, daty `pl-PL` w Europe/Warsaw. Logo SVG zawiera nazwę i znak. |
| Siatka i rytm | Skala 4/8/12/16/24/32/48 px, kontener maks. 1320 px. Odstępy boczne 13–28 px. Karty 4 → 3 → 2 w rzędzie. Wiersze i tabele mają własne reguły. Na mobilnych panelach nawigację można przewijać wewnątrz komponentu. |
| Akcje i ikony | `btn` primary/secondary, `icon-btn` i `text-link`. Przyciski ikon mają dostępną nazwę, ulubione raportują `aria-pressed`. Kontrolki podstawowe mają min. 44 px. Wskaźnik fokusu ma 3 px i offset, akcje mają stany hover i disabled. |
| Formularze | Etykieta powiązana przez zagnieżdżenie, typ pola, HTML constraint validation oraz trwałe komunikaty błędów przewidziane do formularzy Blade. Używać `data-demo-form` wyłącznie w prototypie. |
| Nawigacja | Złącze logo, megamenu z `details`, menu główne, dolna nawigacja, breadcrumbs z aktualną stroną i numerowana paginacja. Przejście do treści dostępne jako pierwszy element Tab. |
| Lista, karta i szczegóły | Duży obraz WebP z proporcjami, nazwa, cena, miejsce, data i branża. Cechy domenowe, rodzaj sprzedawcy i osobne etykiety promowania i weryfikacji. W galerii aktywna miniatura raportuje stan. |
| Modal i filtr | Natywny `dialog`, podpis przez nagłówek, Esc i zwrot fokusu. Filtry otwierają szufladę z prawej na desktopie, panel od dołu na mobile. |
| Powiadomienia i stany | Pasek statusu z rolą `status`, błędy z tekstem i wariantem semantycznym, placeholder skeleton bez ruchu, pusty wynik i strona błędu z akcją powrotu. |
| Komponenty paneli | Boczne menu, elementy metryk, podpisana tabela i opcjonalne przewijanie, wykres z listą tekstowych danych, stan kampanii. Dane demonstracyjne pozostają oznaczone. |
| Reklama | `ad-slot` oraz etykieta, kreacja i CTA odseparowane od kart. Brak kampanii pomija slot. [Formaty](AD_PLACEMENTS.md) |

## Kontrast i wykorzystanie w Blade

Podstawowe pary sRGB sprawdzono według progu 4,5:1 dla małego tekstu. Dodatkowo axe sprawdza widoczne stany prototypów. Pełny audyt zgodności obejmie także obsługę czytnikiem, powiększenie, stany integracji, treści rzeczywiste i zasady sterowania fokusem. [Audyt](AUDYT_ETAPU_02.md)

Docelowe komponenty Blade powinny mieć jawne parametry domenowe i dostępne nazwy, a markup wariantów zachować relację tytułu, etykiety i ceny. Tokeny można przypisać do zmiennych CSS w kompilowanym arkuszu. Dane z szablonów będą domyślnie escapowane. Interaktywność filtra, galerii i kontrolek można przenieść po zatwierdzeniu designu do Alpine.js. Serwer przydziela dane, uprawnienia i sloty. [Architektura](ARCHITECTURE.md)
