# Bezpieczeństwo, prywatność i zgodność

## Panel Etapu 14

Sesja administratora wymaga 2FA, aktywnego konta i zweryfikowanego e-maila. Operacje zbiorcze są związane z autorem i wersją rekordów, a operacje techniczne i eksport wymagają świeżego potwierdzenia tożsamości. Profil jest weryfikowany z metadanymi bazy. Szkice i grafiki prywatne korzystają z odrębnych tras, a wybrane obrazy są kodowane do WebP i publikowane tylko z aktywnym wyglądem. Tryb konserwacji zwraca 503 i zachowuje weryfikację webhooków. [Uprawnienia](ADMIN_PERMISSIONS.md) · [Audyt](ADMIN_AUDIT.md)

## Model zagrożeń

Chronione zasoby obejmują konta i sesje, wiadomości, dokumenty weryfikacji, dane płatności i faktur, klucze integracji, oryginały zdjęć, dane administracyjne i kopie. Granice to klient, kontroler Laravel, prywatna część hostingu, baza MySQL, CRON i dostawcy. Granice dostępu są egzekwowane na każdym zasobie i dla każdego konta organizacji. [OWASP ASVS](https://owasp.org/www-project-application-security-verification-standard/)

| Ryzyko | Mechanizm i dowód w testach |
|---|---|
| Poświadczenia i sesja | Haszowanie Argon2id z parametrami sprawdzonymi na AZ.pl, 2FA TOTP, jednorazowe kody odzyskiwania, reset z wygasającym tokenem. Rotacja identyfikatora po logowaniu i zmianie uprawnień, unieważnienie sesji. Cookies z unikalną nazwą, Secure, HttpOnly dla sesji, SameSite=Lax i Path=/ogloszenia/. Host-only. |
| CSRF i logowanie zewnętrzne | Token dla operacji przeglądarkowych zmieniających stan, OAuth state i PKCE gdzie wspierane, dozwolone powroty w prefiksie, świadome wiązanie tożsamości. Webhook ma ścisły wyjątek i weryfikację kryptograficzną operatora. |
| XSS | Blade domyślnie ucieka treść, redakcyjny HTML przechodzi serwerowy sanitizer z allowlist. CSP ogranicza skrypty i ramki wg decyzji o zaufanych dostawcach. Bez wykonywania przesłanego SVG, HTML i skryptów reklam. |
| Wstrzyknięcia i SSRF | Parametryzacja PDO, lista dozwolonych sortowań i filtrów. Integracje używają docelowych endpointów z konfiguracji. Walidacja URL, protokołu, redirectów i celu w dozwolonej liście. |
| IDOR i organizacje | Policies sprawdzają właściciela, członkostwo i akcję przy każdym odczycie, zapisie, wysyłce, żądaniu statystyk i eksporcie. Losowy publiczny identyfikator uzupełnia kontrolę dostępu. |
| Pliki | Limity liczby, wymiaru, pikseli i bajtów, Fileinfo oraz faktyczne dekodowanie. Losowe nazwy, prywatna kwarantanna, brak wykonywania uploadów, zapis po walidacji, re-encode WebP/JPEG, usuwanie EXIF, dozwolone rozszerzenia i ochrona przed bombami dekompresji. Prywatne załączniki z krótkim podpisem i autoryzacją. |
| Nadużycia i boty | Oddzielne limity na konto, identyfikator i rozważnie przetwarzany adres źródłowy dla logowania, tworzenia ofert, kontaktu, zgłoszeń, API, CRON i AI. W razie wzrostu ryzyka stopniowana kontrola antybotowa z alternatywą dostępności i prywatności. |
| Integracje finansowe | Podpisy, sekwencje i idempotencja w bazie, ograniczona ścieżka kluczy, reautoryzacja wrażliwych operacji, uzgodnienie i mechanizm cofnięcia. |
| Konfiguracja współdzielona | Prywatne ścieżki poza docroot, minimalne uprawnienia MySQL i FS, CRON uruchamiany prywatnie, `APP_DEBUG=false`, brak pliku `.env` w dostępnym obszarze, kontrola hosta i HTTPS. HTTP 403/404 na pliki niedostępne. |
| Łańcuch dostaw i audyt | Lockfile, dependency review, kontrolowane wersje GitHub Actions, skan redakcji sekretów i podatności na każde wydanie. Redakcja logów, aktor, operacja, znacznik czasu, obiekt i korelacja. Dostęp do audytu oddzielny i operacje wrażliwe monitowane. |

Nagłówki bezpieczeństwa zakresowe dla prefiksu, w tym `X-Content-Type-Options`, `Referrer-Policy` i ograniczenie osadzania przez CSP. Politykę HSTS dla całej domeny uzgadnia właściciel domeny. Dla statycznych publicznych wariantów zdjęć reguła rewalidacji/purge pozwala ograniczyć widoczność po wycofaniu oferty. Oryginały, profile prywatne, czaty i faktury nie są przechowywane przez service workera.

## RODO i zgody

Właściciel z prawnikiem przygotuje rejestr czynności, podstawy prawne, listę procesorów, powierzenie i transfery. Dane kontaktowe użytkownika, adres, telefon i wiadomości ujawnia się w minimalnym zakresie. Zgody analityczne, reklamowe i newsletterowe odrębne, widoczne odrzucenie i cofnięcie, wersjonowane pokwitowania. Mechanizmy konieczne do bezpieczeństwa i sesji mają dokumentowaną podstawę. Pomiar reklamy, AdSense, Google Analytics, mapy, AI i dostawcy poczty są objęci kontrolą celu, zakresu i transferów.

Eksport, poprawa i usunięcie używają potwierdzenia tożsamości. Usunięcie wyłącza konto i projekcje publiczne, a zakres prywatnych danych przechodzi wstrzymanie i anonimizację/retencję zgodnie z zatwierdzoną polityką, w tym dokumentami księgowymi. Wstępne operacyjne TTL do zatwierdzenia to token resetu do 60 min, prywatny eksport do 24 h, nieudany plik w kwarantannie do 7 dni, logi techniczne do 30 dni. Retencję rozmów, kopii, dowodów DSA i ewidencji finansowej zatwierdzają odpowiednie role. Odtworzenie kopii stosuje rejestr obowiązujących usunięć przed powrotem do ruchu. [RODO](https://eur-lex.europa.eu/eli/reg/2016/679/oj)

## DSA i procedury

Zakwalifikować usługi hostingu, platformy i ewentualnego internetowego handlu oraz obowiązki i wyłączenia odpowiednie do skali i roli podmiotu. Weryfikacja obejmuje zasady w regulaminie, punkt kontaktu, zgłoszenie treści nielegalnej, moderację, uzasadnienia decyzji, odwołania, transparentność reklam i systemu rekomendacji oraz sprawozdawczość w wymaganym zakresie. Jeżeli przepisy mają zastosowanie, ocenić identyfikowalność przedsiębiorców, ogłaszanie podstaw i dane reklamodawcy. Obsługiwać ochronę małoletnich i niedozwolone kategorie. [DSA](https://eur-lex.europa.eu/eli/reg/2022/2065/oj)

Proces zgłoszenia nadaje ID sprawy i potwierdza odbiór. Moderator weryfikuje podstawę, ogranicza dostęp w razie potrzeby, dokumentuje powód i zawiadamia uprawnione strony bez ujawniania zgłaszającego ponad podstawę prawną. Odwołanie otrzymuje termin i niezależną kolejkę, a decyzja historię. Incydent bezpieczeństwa ma ścieżkę eskalacji, zachowanie dowodów oraz ocenę obowiązku powiadomienia i terminów przez właściciela i opiekuna prywatności.

**Regulaminy, polityki prywatności, informacje DSA, zgody i dokumenty prawne wymagają weryfikacji przed publikacją.**

## Kopie i reakcja

Szyfrowane kopie DB, prywatnych plików i wariantów końcowych z manifestem, poza katalogiem publicznym i dodatkowo poza kontem AZ.pl. Dostęp przywracania ograniczony i audytowany. Rotacja w granicach polityki, okresowy test do odizolowanego środowiska, pomiar RPO/RTO, przywracanie wybranych zakresów i próba przerwanego wdrożenia. Podmiana kodu nie cofa dowolnie bazy. [Wdrożenie](DEPLOYMENT.md)

## Kontrole dostarczone w Etapie 03

Laravel sprawdza host na podstawie `APP_URL`, używa własnego, szyfrowanego cookie sesji z zakresem katalogu oraz middleware ochrony formularzy. Operacje systemowe w panelu są objęte Gate, a polityka ogłoszenia sprawdza właściciela. Odczyty pola tekstowego stosują reguły walidacji, parametryzowane zapytania i ucieczkę w Blade. Użytkownik może przejść tylko do opublikowanych i niewygasłych ofert. Błędy z nieprawidłowym filtrem przekierowują do nazwanej trasy, a limity wyszukiwania działają per źródło.

CSP ogranicza źródła do własnego hosta, a Alpine został skompilowany w wariancie zgodnym z CSP. Odpowiedzi paneli mają `no-store`. W paczce prywatne pliki nie znajdują się w docroot. `.htaccess` odrzuca próby wygenerowania URL do prywatnego kodu i skryptów CLI. Samodzielna diagnostyka wymaga HTTPS i klucza z prywatnego pliku. Logi Laravel są prywatne i rotowane. Zależności są weryfikowane podczas budowania. [Testy](TESTING.md) · [Instalacja](INSTALLATION_AZ_PL.md)

## Konta w Etapie 04

Sesja ma identyfikator rotowany przy logowaniu, dedykowane cookie, szyfrowany ładunek i wersję konta sprawdzaną przy żądaniach. Zmiana statusu i uprawnień unieważnia uprawnienia skojarzone z poprzednią wersją. 2FA jest sprawdzane przed administracją, a operacje wrażliwe wymagają potwierdzenia tożsamości. Rotacja sesji i TOTP odbywają się na MySQL. [Mechanizmy kont](ACCOUNT_SECURITY.md)

Przekierowania pozostają w obrębie portalu, role i dane są sprawdzane po stronie serwera, a weryfikacja e-mail przyjmuje kod przez CSRF chronioną metodę POST. Zapisy zawierające hasło, token, sekret instalacyjny czy kod 2FA są wykluczone z danych odtwarzanych formularzy. Log błędu bazy zapisuje kod bez treści zapytania. Mail kolejkuje szyfrowane dane. Konfiguracja Google i SMTP oraz dokładne parametry AZ.pl są sprawdzane przed wdrożeniem. [OAuth](GOOGLE_OAUTH.md) · [SMTP](SMTP_CONFIGURATION.md)

Profil publiczny pokazuje wybrane pola, a prywatne obrazy są reenkodowane do WebP i udostępniane przez trasę z kontrolą widoczności. Zgody, eksport i anonimizacja mają własne procedury. Dokumenty prawne wymagają weryfikacji. [Prywatność](USER_DATA_PRIVACY.md)

## Ogłoszenia w Etapie 05

Żądania zapisu przechodzą CSRF, walidację, policy właściciela albo granularne uprawnienie moderatora i kontrolę sesji. Zmiany statusu, liczników publikacji i jednorazowego uprawnienia przechodzą wspólną transakcję InnoDB z blokadą użytkownika, ogłoszenia i bieżącej polityki. Status, właściciel i przedpłata pochodzą z bazy. Tekst opisu jest renderowany z escapowaniem Blade.

Zdjęcia są dekodowane wyłącznie jako JPG, PNG lub WebP po sprawdzeniu rzeczywistej zawartości i ograniczeń zasobów. Pliki po ponownym kodowaniu otrzymują losową nazwę w prywatnym katalogu. Zgoda na ujawnienie telefonu działa dla pojedynczej oferty. Numer jest szyfrowany w bazie i zwracany przez odrębne żądanie zweryfikowanego konta, objęte limitami, z odpowiedzią `no-store`. W rewizji pozostaje informacja o udostępnieniu telefonu bez samego numeru.

Import tworzy szkice i odrzuca zewnętrzne źródła zdjęć. Dane wychodzące do CSV przechodzą neutralizację formuł. Statystyki filtrują boty i używają kluczy z ograniczoną retencją. W publicznej odpowiedzi na wygasłe ogłoszenie pozostaje ogólny komunikat z odnośnikiem do katalogu. [Media](LISTING_MEDIA.md) · [Cykl](LISTING_LIFECYCLE.md) · [Audyt](AUDYT_ETAPU_05.md)

## Kontrole wyszukiwarki Etapu 06

Parametry, sortowanie, wartości atrybutów i widoczność mają białe listy sprawdzane na serwerze. Wartości są wiązane przez PDO. Czytelnicy mapy i autocomplete korzystają z osobnych limitów i wspólnej reguły publicznych ofert. Rozmiary próbek, liczba filtrów i prostokąt mapy są ograniczone.

W panelu uprawnienia kategorii, atrybutów, lokalizacji, raportów i płatnych reguł są rozdzielone. Modyfikacje ID i adresu przechodzą transakcję z blokadą wspólnego stanu. Import wykonuje walidację po stronie serwera i ma małą partię. Przeglądarka może pobrać kafelki wyłącznie z hosta dopuszczonego przez CSP po konfiguracji HTTPS. Serwer nie pobiera URL przekazanego przez użytkownika. [Mapa](MAP_INTEGRATION.md) · [Analityka](SEARCH_ANALYTICS.md)

## Komunikacja w Etapie 07

Prywatną rozmowę i zdjęcie można odczytać wyłącznie jako uprawniony uczestnik. Osobna trasa dowodu moderacyjnego weryfikuje zakres zgłoszenia i zapisuje audyt. Idempotencja, CSRF, limity i kontrola członkostwa obejmują API oraz interfejs. Retencja zawiera obsługę zgłoszeń, szablonów i zdjęć. W kopiach zapasowych należy uwzględnić poufność danych MySQL i prywatnego katalogu. [Prywatność](MESSAGING_SECURITY.md) · [Zdjęcia](MESSAGE_ATTACHMENTS.md) · [Moderacja](MESSAGING_MODERATION.md)

## Etap 08 · Granica firmy

Widoki zespołu i mutacje muszą zawsze rozwiązać zasób w bieżącym kontekście firmy. Uprawnienia konta przestają działać po cofnięciu, wygaśnięciu pakietu albo zmianie właściciela. Klient zachowuje swoją kopię rozmowy i odczyt własnych załączników. Administrator ma jawne uprawnienia do moderacji, weryfikacji, konfiguracji i ręcznych uprawnień pakietu. Dostęp do dowodów sprawy ma zapis audytowy.

Zaproszenia używają jednorazowego tokenu w fragmencie adresu i wymagają przypisanego zweryfikowanego konta. Token w bazie jest tylko skrótem. Aplikacja ogranicza rate zaproszeń, spraw, edycji i przesyłania zdjęć. Warianty obrazów trafiają do prywatnego katalogu. Dokładne adresy i współrzędne objęte wyłączeniem widoczności nie przechodzą do opublikowanych danych.

[Uprawnienia](COMPANY_TEAMS.md) · [Własność](COMPANY_OWNERSHIP.md) · [Moderacja opinii](REVIEW_MODERATION.md)

## Giełda zleceń

Zlecenia używają ULID i sprawdzają właściciela na trasach prywatnych. Własność oferty zależy również od aktualnego właściciela firmy. Uprawnienia pracownika do oferty, skrzynki i kontaktów są weryfikowane w bieżącym kontekście. Dostęp do kontaktu i plików zależy od ważnej zgody danej firmie oraz poprawnego rozliczenia w rejestrze. HTML, XML i mapa używają zatwierdzonej projekcji.

Idempotentne zapisy i blokady wierszy obejmują m.in. operacje szkicu, wyboru i kredytu. Zdjęcia przechodzą kontrolę pliku i ponowne kodowanie po stronie serwera. Operator umieszcza uzasadnienie przy dowodach sprawy i zwrocie uprawnień. [Prywatność i retencja](LEAD_PRIVACY.md) · [Moderacja](REQUEST_MODERATION.md)

## Etap 10 · bezpieczeństwo finansów

Callbacki mają odrębne trasy i uwierzytelnienie kryptograficzne. Przekierowanie strony klienta wyświetla zapisany stan. System weryfikuje tożsamość transakcji, kwotę, walutę i właściwe środowisko. Sekrety i dane rozliczeniowe są przechowywane poza katalogiem publicznym. Panel stosuje granularne uprawnienia, potwierdzenie tożsamości i 2FA w operacjach o podwyższonym ryzyku. Do produkcji potrzebne są odrębne kontrole środowiska i akceptacja właściciela.

[Zabezpieczenia](PAYMENT_SECURITY.md) · [Warunki aktywacji](PRODUCTION_PAYMENT_CHECKLIST.md)

## Etap 11 · monetyzacja

Administrator potrzebuje odrębnych praw do raportów, promocji, ręcznych przydziałów, ustawień i odbudowy. Zmiany wymagają aktualnego potwierdzenia tożsamości. Analiza promocji używa podpisanych adresów, deduplikacji sesji i granic czasu. Odnowienia automatyczne są wyłączone. [Uprawnienia](ENTITLEMENTS.md)

## Etap 12 · reklamy

Prywatne obrazy są reenkodowane do WebP i podawane przez autoryzowane ścieżki. Zakup, moderacja, dostęp zespołu i raporty mają odrębne uprawnienia. Emisję i kliknięcia zabezpiecza krótki bilet, a budżety egzekwuje transakcja MySQL. [Prywatność](AD_PRIVACY.md) [Nieważny ruch](AD_INVALID_TRAFFIC.md)

## Publikacje bez konta w Etapie 14.1

Potwierdzenie poczty ustala zakres publikacji lub rozmowy. GET wyświetla formularz, a POST z CSRF dokonuje jednorazowej wymiany pod blokadą właściciela. Dane pocztowe i wiadomości są szyfrowane. Moderator widzi wyłącznie wątek oznaczony zgłoszeniem. Zamówienia gości podlegają tej samej kontroli podpisów i realizacji co zamówienia kont.

[Bezpieczeństwo gości](GUEST_SECURITY.md) · [Przeniesienie do konta](GUEST_ACCOUNT_MERGE.md)

## Redakcja i integracje

Publiczne dokumenty i grafiki korzystają z zatwierdzonej projekcji. Odczyt szkicu, historii i pliku wersji wymaga odpowiedniego zakresu i uwierzytelnionej administracji. Szkice API wymagają osobnego wygasającego tokenu z zakresem. Dane wpisywane przez redakcję pozostają tekstem lub sprawdzonymi blokami. Zewnętrzny film jest uruchamiany po interakcji i ograniczony do dozwolonych ramek.

Import przypina zweryfikowany publiczny adres dla HTTPS, odrzuca przekierowania i DTD, ogranicza odpowiedź i zapisuje krótką historię błędów. Linki newslettera są jednorazowe i wrażliwe na zmianę wersji dostępu. [RSS](RSS_IMPORT.md) · [Newsletter](NEWSLETTER.md) · [API](CMS_INTEGRATION_API.md)
