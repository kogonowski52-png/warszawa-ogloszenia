# Harmonogram wdrożenia

Kolejność wdrożeń przewiduje Xostroleka.pl w katalogu głównym po potwierdzeniu prób Etapu 14 i przygotowaniu migracji istniejących danych. Warszawa pozostaje odrębnym wdrożeniem w podkatalogu. [Plan Ostrołęki](XOSTROLEKA_ADAPTATION_PLAN.md)

Kolejność poniżej jest planem produktu. Zależności oznaczają wcześniejsze etapy, których kontrakty są potrzebne. Po każdej pozycji zebrać wynik testów, zmiany dokumentacji, zrzuty lub logi i akceptację zakresu. Bramka AZ.pl obowiązuje od projektu po wydanie. Płatne i zewnętrzne integracje pozostają wyłączone do testów sandbox i decyzji właściciela. [Wymagania](REQUIREMENTS.md) · [Bramki jakości](ACCEPTANCE_CRITERIA.md)

| Etap | Zakres | Zależności i testy | Kryterium odbioru |
|---|---|---|---|
| 01. Dokumentacja i koncepcje graficzne | Plan, wymagania, architektura, DB, polityki treści i modułów, AZ.pl, trzy HTML/CSS/JS × główna, wyniki, szczegóły. Przełącznik, lokalne materiały, raport i PR. | Pusty checkout. Playwright dla 4 ekranów, ścieżki, axe, przegląd graficzny, zrzuty i próba prefiksu. | Komplet dokumentów i dowody. Właściciel wybiera kierunek przed etapem 02. Brak prac nad Laravel w tym etapie. |
| 02. Docelowy design system | Koncepcja D, 40 widoków, biblioteka tokenów, siatka, komponenty kart, ogłoszeń, formularzy, paneli, reklam, katalogu, stanów błędu i mobilnych. Zasady ilustracji i redakcji. | 01 i decyzja właściciela. Kontrast, klawiatura, małe ekrany, 200%, kontrola Shift i layout slotów. | Jedna zatwierdzona biblioteka wzorców i gotowe specyfikacje do Blade/Tailwind. |
| 03. Fundament aplikacji i baza danych | PHP 8.4, Laravel 13, MySQL, migracje rdzenia, Blade D, Vite, katalog odczytowy i operacje systemowe. ZIP, SQL, proces kolejki i wygrodzony test Apache. | Akceptacja D w Etapie 02. Próba importu, SSR i tras prefiksu w Apache i MySQL. Potwierdzenie PHP HTTP/CLI, CRON, MySQL, izolacji, rewrite i SMTP AZ.pl przed wdrożeniem na tym pakiecie. | Lockfile i CI, czysta migracja i schema dump odtworzone, testy na MySQL, model public/private i assety pod prefiksem. |
| 04. Konta, autoryzacja i uprawnienia | Rejestracja e-mail i Google, odzyskiwanie, 2FA, sesje bazodanowe, granularne role, profil i firma, zgody, eksport, anonimizacja, zarządzanie kontami i pierwszy administrator. | 03. PHPUnit i E2E na MySQL, powroty OAuth, blokady, rotacja sesji, SMTP, aktualizacja SQL i izolacja podkatalogu. | Konta i administracja pod kontrolą serwera, testowy ZIP, instrukcje FTPS/phpMyAdmin oraz zgodność AZ.pl do potwierdzenia przed wdrożeniem. |
| 05. System ogłoszeń | Dziewięć kroków kreatora, atrybuty, zdjęcia, rewizje, moderacja, cykl publikacji, limity, ulubione, kontakt, zgłoszenia, statystyki, import i eksport. Fundament płatnych ogłoszeń. | 03–04. Test cyklu i rewizji, upload, odmowy, terminy i wygasanie przez CRON, aktualizacja MySQL 8.0 i 8.4. | Oferta przechodzi cykl z polityką, ponowienia są bezpieczne, prywatne media są chronione i uprawnienie publikacyjne podlega kontroli. [Audyt](AUDYT_ETAPU_05.md) |
| 06. Kategorie, lokalizacje i wyszukiwarka | 20 korzeni, podkategorie, parametry i polityki, wszystkie dzielnice i okolice, pełny tekst, synonimy, filtry, sortowania, promień, mapy, siatka, lista, zapis wyszukiwania. | 03 i 05. Fixture słownika, zapytania z wieloma filtrami, DST i lokalizacja, `EXPLAIN ANALYZE`, mapa i zakres publikacji. | Powtarzalne wyniki z kontrolowanym czasem, jawne pola, edytowalne atrybuty i mapa z alternatywą. [Audyt](AUDYT_ETAPU_06.md) |
| 07. Wiadomości i powiadomienia | Skrzynka, załączniki prywatne, uczestnicy, blokady, moderacja, odczyty, preferencje, centrum i poczta. | 04–06 plus prywatny CRON i SMTP. Równoległe wysyłki, kursory, limity, próba wznowienia, test dwóch kont i aktualizacja SQL. | Odbiór na Apache i MySQL, paczka testowa, potwierdzenie parametrów rzeczywistego AZ.pl przed wdrożeniem. [Audyt](AUDYT_ETAPU_07.md) |
| 08. Katalog firm i opinie | Profile, role, weryfikacja i statusy, usługi, godziny, portfolio, galeria, obszar działania i leady, opinie, odpowiedzi, reputacja. | 04–07. Test prywatności dokumentów, weryfikacji, uprawnionych opinii i deduplikacji, odczytu leadów przez właściwe firmy. | Publiczne dane, prywatne dokumenty, poprawna kontrola reputacji i panel firmy. |
| 09. Giełda zleceń | Dodanie zlecenia, kategorie i obszar, moderacja, oferty wykonawców, wybór i dyskusja, zamknięcie i nadużycia. | 05–08. E2E wystawienia i wyboru, próba duplikacji przypisania, prywatność ofert i rozmów. | Jawna historia i jedna skuteczna zmiana wyboru, zamknięcie i prywatne dane. |
| 10. Płatności i fakturowanie | Zamówienia, kontrakt PSP, Przelewy24 i PayU, BLIK, przelewy, karty, webhooki, uzgodnienia, refund i faktury przez adapter. | 03–04, warunki kont operatorów, bezpieczne HTTPS prefiksu. Test sandbox podpisów, duplikacji, powrotu, opóźnienia, refund i korekty. | Zero podwójnego skutku, zgodność księgi i raport uzgodnienia obu operatorów, obsługa statusów z bazy. |
| 11. Pakiety, abonamenty i promowanie | Limity, bony i rabaty, polecenia, publikacje, uprawnienia, podbicie, wyróżnienie, miejsca na głównej i w kategorii, abonamenty i Premium. | 05–06, 08, 10. Wyścig o ostatni limit, ważność, snapshot ceny, zwrot po zużyciu, odnowienie i czas. | Administrator edytuje ceny i zasady, uprawnienia działają transakcyjnie, promocje jawnie oznaczone. |
| 12. System reklamowy i panel reklamodawcy | Konto, zakup, inwentarz i kalendarz, kreacje, wersje, moderacja, target, emisja, pacing, limity, mobilne i natywne sloty, raporty i rezerwacje. | 02, 04, 06, 10–11. Współbieżna rezerwacja, rozliczenie, zakaz po end_at, rotacja, brak emisji i CLS, izolacja klientów. | Rezerwacja i emisja rozliczone, wszystkie formaty mają reguły i fallback, raporty rzeczywistych zdarzeń. |
| 13. Google AdSense | Consent/CMP, pozycje i kontekst emisji, konfiguracja i wyłączenie, zastępstwo, ruch nieważny i prawo. | 12, decyzja dostawcy i właściciela. Test braku zgody, niedozwolonej treści, wyłączenia, retencji, UI z reklamą testową wg reguł. | Integracja w dopuszczonych obszarach i jurysdykcji, pełna kontrola emisji i zgód. |
| 14. Panel administracyjny | Dashboard SaaS oraz moduły operacyjne, RBAC, audyt, diagnostyka, kopie, błędy i integracje. Docelowy raport opiera się na 18. | 03–12. Testy macierzy ról, płatności, odwołania, unieważnienie sesji, brak ujawnienia PII/sekretów. | Kompletny zakres z macierzy panelu, ćwiczenie interwencji i dostępowa izolacja. |
| 15. CMS i poradniki | Strony, wersje, podgląd, menu, SEO redakcyjne, pomoc, cennik, reklama, regulaminy do weryfikacji, newsletter i artykuły sponsorowane. | 04, 07, 11–14. XSS, prawa, harmonogram, sponsor, podgląd przed publikacją i opt-out. | Redaktor publikuje bez edycji kodu, wrażliwa treść wymaga odrębnej akceptacji. |
| 16. Funkcjonalności AI | Wymienne porty, pomysły tytułu/opisu, korektor, klasyfikacja, jakość, duplikaty, spam, moderacja i wyszukiwanie semantyczne. | 05–06, 14 i zgoda na dostawcę. Korpus polski, failover, limity i koszt, walidacja odpowiedzi, regresja klasycznego wyszukiwania i PII. | Kierowane przez człowieka sugestie, odłączalność, koszt kontrolowany i fallback widoczny. |
| 17. SEO lokalne | Strony dzielnic i miejscowości z ofertami, połączenia z kategoriami, metadane, GSC, sitemap, robots, canonical, 301, OG, schema i linkowanie. | 06, 08, 09, 15. Crawler próbny, walidacja XML/JSON-LD, statusy, stronicowanie, próba prefiksu i filtrów. | Tylko zatwierdzone unikalne strony są indeksowalne, sitemap zgodna, dokument kontroli root robots. |
| 18. Analityka i statystyki | Faktyczne zdarzenia ruchu, wyświetlenia i kontakty, zestawienia firmy i reklamy, raporty administracji, eksport, GA wg zgód i ślad uzgodnienia finansowego. | 05, 07–12, 14, 17. Deduplikacja, sprzeczne zgody, agregat vs źródło, CTR zero, różnice danych i koszt DB. | Zgodność okresów, źródeł i kwot, rzetelne dane w raportach z informacją o opóźnieniu. |
| 19. PWA i dopracowanie wersji mobilnej | Instalowanie, offline, scope, aktualizacje cache, mobilna nawigacja, galerie i optymalizacja slotów, obrazów i map. | 02 i działające publiczne oraz kluczowe prywatne strony. E2E urządzeń, zmiana wersji i offline, kontrola CWV i wykluczenia prywatnych danych. | PWA działa w prefiksie, z bezpiecznym cache i zgodnym UX na docelowych mobilnych przeglądarkach. |
| 20. Bezpieczeństwo i zgodność prawna | Audyt OWASP, RODO, DSA, zgody, odwołania, prawa osób, dokumenty do weryfikacji, retencja, dostęp, backup/restore, incydenty. | 04–19, właściciel i prawnicy. Testy odmowy, upload, eksport/usunięcie, MFA, audyt, odtworzenie i dry run incydentu. | Brak otwartych problemów wysokiego ryzyka i zatwierdzone wymagane polityki oraz decyzje zakresu prawnego. |
| 21. Testy integracyjne, E2E i wydajnościowe | Macierz platform, moduły i granice, MySQL i CRON AZ.pl, zbieżność transakcji, dostępność, CWV, obciążenie i długotrwałe działanie. | 04–20. Cała macierz [testów](TESTING.md), pomiar ograniczeń planu, regresje i kopia danych. | Raport z wynikami, naprawy regresji, zmierzone cele i znane ograniczenia zaakceptowane. |
| 22. Instalator FTP/phpMyAdmin | GitHub Actions wytwarza ZIP, vendor i assety, SQL, prywatny runner cron-5min.php, preflight, instalator i admin, SMTP, runbook aktualizacji i odtwarzania. | 03 i 20–21. Czysty i przerwany import, próby na równoważnym AZ.pl wyłącznie FTPS/phpMyAdmin, 3 cykle CRON i blokada HTTP, kontrola root przed i po. | Powtarzalna instalacja, aktualizacja bez utraty danych i udana próba przywrócenia oraz raport zgodności. |
| 23. Audyt przedprodukcyjny i wydanie produkcyjne | Wersja tagowana, finalne instrukcje, audyt techniczny i prawny, smoke na staging, monitoring, wsparcie i przygotowanie go-live. | 20–22. Próba instalacji/wznowienia, prawa, płatność w sandbox, raport wydajności i status wszystkich decyzji. | Właściciel zatwierdza wydanie i termin. Uruchomienie produkcji tylko jako kontrolowany proces. |

Etap 08 wprowadza katalog i prywatną obsługę firm, ścieżki weryfikacji, opinie, statystyki i czasowe uprawnienia. Komercyjna emisja, zakup uprawnień, fakturowanie i dowód wykonania usługi pozostają w zaplanowanych etapach. Odbiór katalogu obejmuje galerię, wyniki CI oraz próbę instalacji i zachowania danych.

## Etap 09 · giełda zleceń

Zakres obejmuje wymianę ofert na usługi, dopasowanie firm, kosztorysy, negocjacje i udostępnianie kontaktu według konfiguracji. Pełne rozliczenia i kolejne decyzje produktowe wymagają osobnego etapu. [Raport Etapu 09](AUDYT_ETAPU_09.md)

## Etap 10 · płatności i rozliczenia

Etap obejmuje sprzedaż własnych produktów portalu, rejestr wpłat i zwrotów, realizację uprawnień, faktury, korekty, krajowy profil KSeF, panel finansów i testową paczkę AZ.pl. Aktywacja produkcyjna ma osobną bramkę. Rozliczenia wykonawców, abonamenty cykliczne i nowe mechanizmy promocji nie należą do odbioru tego etapu.

[Finanse](PAYMENTS.md) · [Weryfikacja](AUDYT_ETAPU_10.md)

## Etap 11 · monetyzacja

Etap 11 obejmuje monetyzację, publikacje, promocje, ręczne odnowienia i optymalizację raportów. Niezależne kampanie, AdSense, miejscówki i treści sponsorowane zachowują swój status planu. [Zakres Etapu 11](MONETIZATION.md)

## Etap 12 · kampanie reklamowe

Zakres obejmuje inwentarz, reklamodawców, zakup, moderację, pomiar i raporty. AdSense i komercyjna aktywacja pozostają na liście przyszłych zmian. [Zakres Etapu 12](ADVERTISING.md)

## Etap 14.1 · Ogłoszenia i zlecenia bez konta

Zakres obejmuje model właściciela, pocztę, obieg moderacji, kontrolowane rozmowy, zakup świadczeń, retencję oraz transakcyjne przypisanie publikacji do konta. Odbiór obejmuje oba profile AZ.pl i bazuje na oddzielnym Draft PR po Etapie 14 FIX.

[Macierz i kryteria odbioru](STAGE_14_1_ACCEPTANCE_MATRIX.md)

## Etap 15 · CMS i portal redakcyjny

Wersjonowane materiały, katalog artykułów, kalendarz, platforma sponsorowana i narzędzia redakcji korzystają z fundamentu Etapu 14.1. Zakres obejmuje również kontrolowane kanały newslettera, RSS, szkice API i kontrakt pochodzenia bez wykonywania automatyzacji. [Macierz](STAGE_15_ACCEPTANCE_MATRIX.md)
