# Macierz odbioru Etapu 15

| Scenariusz | Wynik Playwright |
|---:|---|
| 01 | Autor utworzył szkic w edytorze blokowym. |
| 02 | Redaktor zweryfikował i zaakceptował rewizję. |
| 03 | Wydawca opublikował zaakceptowaną wersję i otworzył ją publicznie. |
| 04 | Publiczny adres nie ujawnia szkicu, a podgląd redakcyjny wymaga sesji. |
| 05 | Przywrócenie wersji 1 utworzyło trzecią rewizję i pozostawiło publiczny materiał dostępny. |
| 06 | Normalny CRON opublikował zaplanowany materiał po upływie ustawionego w fixture terminu. |
| 07 | Opublikowana aktualizacja pokazała odwołanie wydarzenia. |
| 08 | Artykuł wyświetlił aktywne powiązane ogłoszenie i pominął wygasłe. |
| 09 | Publiczny artykuł prowadzi do właściwej aktywnej wizytówki firmy. |
| 10 | Reklamodawca przesłał brief i złożył zamówienie na pakiet. |
| 11 | Dwa powtórzenia potwierdzenia nie utworzyły następnego świadczenia. |
| 12 | Publiczny materiał oznaczono jako sponsorowany i dodano rel=sponsored do jego linku. |
| 13 | Administrator utworzył własną stronę i przekazał ją do normalnego obiegu. |
| 14 | Opublikowane menu zawiera rzeczywisty link do strony CMS. |
| 15 | Formularz zapisał oczekującą zgodę i wysłał link do lokalnego Mailpit. |
| 16 | Czytelnik potwierdził zapis jednorazowym kodem, używając formularza POST. |
| 17 | Skrzynka otrzymała pierwsze wydanie. Następne pominęło adres po wycofaniu zgody. |
| 18 | Izolowany odczyt RSS utworzył jeden temat z odnośnikiem i nie powielił treści. |
| 19 | API utworzyło szkic idempotentnie. Nie udostępnia akcji publikacji ani tokenu po wydaniu. |
| 20 | Drugi autor nie uzyskał dostępu do cudzego szkicu. |
| 21 | Dwie instalacje pod różnymi ścieżkami nie ujawniły dokumentów ani tokenów drugiej bazy. |
| 22 | Regresja tego samego wydania potwierdziła pełny obieg ogłoszenia bez rejestracji. |
| 23 | Regresja tego samego wydania potwierdziła zlecenie bez konta do zamknięcia. |
| 24 | Przed założeniem danych odbioru obie bazy nie zawierały kont, treści CMS, ofert ani briefów. |

Raport scenariuszy jest zapisywany jako scenarios.json obok galerii. Test dostępności zapisuje listę wykrytych naruszeń do dostepnosc.json. Regresja ogłoszeń i zleceń korzysta z 28 obiegów Etapu 14.1 wykonywanych na tym samym wydaniu aplikacji.

[Audyt](AUDYT_ETAPU_15.md) · [Odtworzenie środowiska](STAGE15_PREVIEW.md)
