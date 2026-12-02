# Wymagania produktu

## Obowiązujące uwarunkowania

- Język polski, waluta PLN, prezentacja czasu w Europe/Warsaw. Lokalne ogłoszenia dla Warszawy wraz z 18 dzielnicami i okolicznymi miejscowościami. Interfejs zachowuje polskie formaty dat, walut i nazw.
- Produkcja na współdzielonym AZ.pl, pod `/ogloszenia/` istniejącej domeny. PHP 8.4 preferowane, Laravel 13 po potwierdzeniu zgodności i MySQL 8.0+. Instalowanie i aktualizowanie ZIP oraz SQL przez FTP/FTPS i phpMyAdmin. CI kompletuje zależności i assety. Szczegóły i warunki uruchomienia opisuje [profil AZ.pl](HOSTING_AZ_PL.md).
- Ogłoszenia z danymi osobowymi, moderacja, rozliczenia i raporty mają jasno zdefiniowaną widoczność, podstawę przetwarzania, reguły usuwania i operacje audytowane.

## Zakres funkcjonalny

Identyfikatory są podstawą śledzenia zakresu. Numery etapów wskazują moment dostarczenia modułu, a próby przekrojowe dodatkowo obejmują etapy 20–23.

| ID i obszar | Wymagania | Etapy |
|---|---|---|
| PUB-01 Portal | Strona główna, menu, wielopoziomowe kategorie, promowane, najnowsze i popularne wg zatwierdzonego okresu. Karuzela lub siatka renderowana także bez reklamy. | 02, 05, 06, 11, 18 |
| PUB-02 Wyszukiwanie | Fraza, dynamiczne parametry i filtry, sortowanie, lokalizacja z hierarchią dzielnic i miejscowości, promień, lista, siatka i mapa. Użytkownik może zachować i udostępnić adres wyszukiwania. | 06 |
| PUB-03 Powrót do ofert | Obserwowane, zapisane wyszukiwania z opt-in powiadomień, porównanie pól z tej samej kategorii z wyraźnym oznaczeniem braków. | 05–07 |
| PUB-04 Informacje | Publiczne profile sprzedających, katalog firm, giełda zleceń, poradniki, centrum pomocy, cennik, oferta reklamowa, regulamin, prywatność i informacje DSA zgodne z oceną prawną. | 08, 09, 11, 12, 15, 20 |
| LIS-01 Kreator | Wersja robocza, wybór kategorii i schematu, wymagane pola, galeria, zdjęcia, dozwolone materiały wideo, precyzja lokalizacji, dostępność, cena, podgląd, formularz uzupełnienia błędów. | 05, 06 |
| LIS-02 Cykl życia | Publikacja po spełnieniu polityki, moderacja, poprawki, wersje, odnowienie, wygaśnięcie z przypomnieniem, archiwizacja, kopiowanie do szkicu, zarządzanie dostępnością. | 05, 07, 11 |
| LIS-03 Operacje | Wyświetlenia i kontakty per oferta, raporty i zgłaszanie nadużyć, import i eksport z weryfikacją uprawnień, schematu i podglądem błędów wierszy. | 05, 14, 18 |
| ACC-01 Tożsamość | Konta prywatne i firmowe, rejestracja i e-mail, logowanie i reset, Google OAuth, opcjonalna weryfikacja telefonu, 2FA z odzyskiwaniem. Dostęp do panelu administracji wymaga 2FA. | 04, 20 |
| ACC-02 Konto | Historia aktywności, płatności i faktur, ustawienia zgód i powiadomień, eksport, usuwanie konta z wyjątkami retencji, blokowanie użytkowników i reputacja. | 04, 07, 08, 10, 20 |
| MSG-01 Komunikacja | Prywatne wątki przy ogłoszeniu, firmie lub zleceniu, blokady, zgłoszenia, liczniki nieprzeczytanych, powiadomienia in-app i e-mail z opcjami, odświeżanie bez WebSocket. | 07 |
| COM-01 Profil firmy | Publiczny profil z logo, okładką, portfolio, galerią, godzinami otwarcia i wyjątkami, obszarem, listą usług i kontaktami. Weryfikacja danych firmy w osobnym procesie. | 08 |
| COM-02 Prowadzenie firmy | Role zespołu firmy, panel, formularze leadów i zapytania ofertowe, statystyki, opinie i kontrolowana odpowiedź, status Premium z aktywnego uprawnienia. | 08, 09, 11, 18 |
| JOB-01 Giełda | Dodanie zlecenia z lokalizacją, budżetem i terminem, moderacja, oferty wykonawców, prywatna odpowiedź, wybór, zamknięcie i kontrola dostępu do danych. | 09 |
| MON-01 Sprzedaż | Limity bezpłatne, płatne publikacje i kategorie, podbicie, wyróżnienie, promowanie na głównej i w kategorii, pakiety ogłoszeń i promocji, abonamenty firmowe, profile Premium, rabaty, polecenia, artykuły sponsorowane, powierzchnie własne i AdSense. | 10–13, 15 |
| PAY-01 Finanse | Zamówienia, statusy, Przelewy24, PayU i rozszerzalny adapter, BLIK, przelewy i karty przez operatora, podpisy, deduplikacja, zwroty, faktury, raporty i adapter fakturowy. | 10, 11, 18 |
| ADS-01 Reklamodawca | Rejestracja, panel, zakup i rozliczenia, kalendarz i rezerwacja, upload, przegląd i moderacja, czas emisji, desktop/mobile, rotacja, targetowanie lokalizacji i kategorii, limity, wyświetlenia, kliknięcia i CTR, raporty, zakończenie, zastępstwo. AdSense zależny od polityki i zgód. | 12, 13, 18 |
| ADM-01 Operacje | Oddzielny panel SaaS i raporty. Użytkownicy, firmy, ogłoszenia, lokalizacje, kategorie, schematy, kolejki moderacji, płatności i sprzedaż, reklama, SEO, treść, komunikacja, integracje, role, logi, kopie i diagnostyka. [Macierz panelu](ADMIN_PANEL.md) | 14–18, 20, 22 |
| SEO-01 Widoczność | Kuratorowane strony kategorii, lokalizacji i połączeń, metadane, sitemap, breadcrumbs, kanonikalizacja, robots, 301, Open Graph, dane strukturalne, GSC, GA, linkowanie wewnętrzne, CWV i kontrola filtrów oraz duplikatów. | 17–19 |
| AI-01 Asystent | Opcjonalne poprawki językowe, opis, tytuł, kategoria, ocena jakości, spam, duplikaty, propozycje dla moderatora i semantyka wyszukiwania. Budżety, awarie, wyłączenie i wymienny dostawca. | 16 |
| PWA-01 Mobilność | Responsywność od małych ekranów, instalowalność tam, gdzie wspierana, cache publicznych zasobów, bezpieczny zakres service workera i komunikaty offline. | 02, 19 |

## Reguły przekrojowe

| ID | Wymaganie |
|---|---|
| NFR-A11Y | Cel WCAG 2.2 AA. Klawiatura, fokus, etykiety, kontrast, komunikaty, duże cele dotykowe, dostępna alternatywa dla map, dialogów i galerii. |
| NFR-PERF | Budżety ruchu, pamięci i zapytań pod AZ.pl, stronicowanie, cache z celowaną invalidacją, miniatury, responsywne assety i zarezerwowane sloty reklamowe. |
| NFR-SEC | OWASP, izolacja kont i firm, CSP, CSRF, XSS, SQLi, IDOR, limity, ochrona antybotowa, walidacja plików, podpisane webhooki, stan finansowy spójny przy ponowieniach. |
| NFR-LEGAL | RODO, zgody cookies, procedura DSA według kwalifikacji, zgłoszenia i odwołania, zarządzanie retencją, audyt. Prawo i polityki wymagają weryfikacji przed publikacją. |
| NFR-OPS | Pakiet ZIP/SQL, diagnostyka, pierwszy administrator, bezpieczny CRON, SMTP, monitoring, kopie i próby odtworzenia, tryb serwisowy oraz aktualizacja z zachowaniem danych. |
| NFR-DATA | Dane produkcyjne pochodzą z bazy i zweryfikowanych źródeł. Przykładowe dane wizualne pozostają w prototypach. Idempotencja zmian finansowych i zdarzeń, wersje cennika i reguł. |
| NFR-SEPARATION | Brak ingerencji w stronę domeny, publiczny wyłącznie frontend portalu. Ścieżki, cookies, zasoby, przekierowania, narzędzia instalacji, cron i PWA respektują granice katalogu. |

[Mierzalne kryteria odbioru](ACCEPTANCE_CRITERIA.md) · [Etapy](ROADMAP.md)
