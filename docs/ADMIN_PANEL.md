# Panel administracyjny

Panel działa pod ścieżką `admin` wewnątrz instalacji, z własnym layoutem, 2FA i krótszą sesją. Pulpit pokazuje moment odczytu i zakres danych, a nawigacja grupuje trasy istniejących modułów zgodnie z uprawnieniami. [Pulpit](ADMIN_DASHBOARD.md) · [Nawigacja](ADMIN_NAVIGATION.md)

| Moduły interfejsu | Operacje | Dostęp i dowód |
|---|---|---|
| Dashboard, raporty sprzedaży i ruchu | Przegląd stanu, opóźnienie danych, eksport z filtrem i strefą czasu | Tylko właściwy zakres roli. Sprzedaż z księgi, ruch z zaakceptowanych zdarzeń i agregatów. |
| Użytkownicy i firmy | Status, zawieszenie, reset z uprawnieniami, członkostwo, weryfikacja firmy, blokady, żądania prywatności | Wsparcie bez nadmiarowych PII, szczególne uprawnienia do dokumentów. |
| Ogłoszenia, moderacja, zgłoszenia i odwołania | Filtry kolejki, przydział, dowód, decyzja z powodem, przegląd, eskalacja, odwołanie | Moderator, odwołujący niezależny zakres, log prywatny z identyfikatorem sprawy. |
| Kategorie, atrybuty, lokalizacje | Migracja drzewa, wersje schematu, opcje, reguły, aliasy, geografia | Redaktor taksonomii, podgląd zmiany, audyt i zadania migracji. |
| Płatności i faktury | Uzgodnienia, status, zwroty, dokumenty, korekty, eksport | Rola finansów, reautoryzacja dla zwrotu, akceptacja według progu. |
| Abonamenty, pakiety, rabaty | Aktualne plany, cenniki, warunki limitów, okresy, kody, polecenia, wersje | Finanse konfigurują, operator zatwierdza na podstawie podglądu. |
| Kampanie reklamowe i AdSense | Inwentarz, kalendarz, kreacje, decyzje, target, reguły wyłączeń, pomiar i rozliczenie | Operator reklam oraz moderator. Wyłączenie awaryjne audytowane. |
| Zarządzanie SEO | Publikacja stron lokalnych, metadane, sitemap, noindex i przekierowania | Redakcja SEO, kontrola ścieżki, statusu i konfliktów. |
| Menu, portal, sekcje i wygląd | Rewizje, podgląd, publikacja, nawigacja, pozycje i widoczność | Redakcja odrębna od administracji technicznej, walidowane dane i pliki. |
| Powiadomienia i szablony | Komunikaty portalu, pola szablonów, kolejka i stan błędu dostawcy | Redakcja i operator komunikacji. |
| Ustawienia systemowe i integracje | Diagnostyka CRON i SMTP, stan integracji, limity i konserwacja | Administrator techniczny i role modułowe. |
| Role i uprawnienia | Przydziel, odbierz, rewizja uprawnień, lista skutecznych ról | Zasada najmniejszego dostępu, MFA, kontrola eskalacji i podwójna akceptacja kluczowych zmian. |
| Centrum pomocy | Publiczny formularz, uwierzytelnienie gościa, korespondencja, notatki wewnętrzne, terminy i załączniki | Zakres właściciela sprawy i osobna rola wsparcia. |
| Podejrzane rejestracje | Lista sygnałów, ręczna weryfikacja, czasowe wstrzymanie aktywacji i zwolnienie | Odrębne uprawnienie i audyt decyzji. |
| Dzienniki działań administratorów | Wyszukiwanie po akcji, obiekcie, aktorze i identyfikatorze korelacji | Bez modyfikacji z UI, dostęp bezpieczeństwa, szyfrowane kopie i retencja. |
| Kopie zapasowe, diagnostyka i historia błędów | Stan zapasów, identyfikatory prób, użycie zasobów, ostatni CRON, kolejki, problemy połączeń | Operator techniczny, bez publicznych logów, PII, sekretów i pełnych payloadów. |

## Role i operacje wrażliwe

Administrator techniczny konfiguruje platformę. Wsparcie operuje na ograniczonych profilach. Moderacja zarządza treścią i sprawami. Redakcja, SEO, finanse, reklamy i opiekun prywatności mają rozłączne uprawnienia przyznawane indywidualnie. Administrator uprawnień zatwierdza wrażliwe przydziały i nie podnosi własnej roli. Awaryjne odzyskanie systemu jest odrębną audytowaną procedurą zatwierdzoną przez właściciela.

Domyślny zakres to jawnie dozwolone przypadki użycia. Zmiana roli powoduje wygaszenie dostępu bieżących sesji do chronionego zakresu. Eksport, korekta finansowa, publikacja cennika, zmiana polityki retencji, konfiguracja dostawcy i akcje masowe wymagają podglądu skutków oraz weryfikacji uprawnienia na każdym rekordzie. Wysłanie formularza i webhooka generuje identyfikator korelacji bez danych sekretów. [Bezpieczeństwo](SECURITY.md)

Operacje przypisania kategorii i widoczności uwzględniają kupiony okres, limity, wymagania moderacji oraz zapisane świadczenia. Centrum operacyjne prowadzi do właściwej kolejki pomocy i rejestracji, a historia zadań pokazuje stany wykonania i korelacje.

[Operacje zbiorcze](ADMIN_BULK_OPERATIONS.md) · [Opłacone oferty](ADMIN_PAID_LISTINGS.md) · [Zgłoszenia pomocy](SUPPORT_TICKETS.md) · [Rejestracje](SUSPICIOUS_REGISTRATIONS.md) · [Kolejka](QUEUE_HISTORY.md)
