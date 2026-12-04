# Profil produkcyjny AZ.pl

Warszawa Usługi ma działać na współdzielonym hostingu AZ.pl pod `https://warszawa-uslugi.pl/ogloszenia/`. Istniejący katalog główny, pliki, aplikacja, baza i konfiguracja domeny pozostają poza paczką. Poniższe warunki obowiązują przed wdrożeniem na AZ.pl i przy odbiorze instalatora w Etapie 22.

## Źródła i status potwierdzenia

| Materiał | Status w Etapie 01 |
|---|---|
| [Pomoc techniczna AZ.pl](https://pomoc.az.pl/) i [oferta hostingu AZ.pl](https://az.pl/hosting/) | 2 grudnia 2026 proxy środowiska odpowiedziało `CONNECT 403` dla oficjalnych hostów. Treść dokumentacji i warunki konkretnego pakietu oczekują na sprawdzenie. Projekt używa przekazanych wymagań, a wartości limitów i lokalizacja mechanizmu CRON są punktami diagnostyki. |
| [Wyszukanie cron-5min.php w pomocy AZ.pl](https://pomoc.az.pl/?s=cron-5min.php) | Ustalić w oficjalnej instrukcji lub przez potwierdzenie pomocy AZ.pl ścieżkę, sposób wywołania, konto wykonujące, interpreter PHP, okres i limity. Mechanizm `cron-5min.php` jest wymaganiem zlecenia. |
| [Laravel 13](https://github.com/laravel/docs/blob/13.x/releases.md) i [Deployment](https://github.com/laravel/docs/blob/13.x/deployment.md) | Potwierdzono wsparcie PHP 8.3–8.5 i zestaw podstawowych rozszerzeń. Nie potwierdzono ich dostępności na koncie AZ.pl. |
| [MySQL 8.0 CHECK](https://dev.mysql.com/doc/refman/8.0/en/create-table-check-constraints.html) | Projekt wymaga egzekwowania `CHECK` dostępnego od 8.0.16 i zgodności MySQL 8.0+. Weryfikacja na faktycznej instancji jest warunkiem wydania. |

Dokumentacja operatora wyjaśni dostępność funkcji, ale miarodajny wynik musi dotyczyć pakietu, konta, mapowania domeny i interpretera CRON używanego przy wydaniu. Po uzyskaniu dokumentów dopisać konkretne adresy instrukcji i datę weryfikacji, sprawdzić panel i zachować zanonimizowane wyniki diagnostyczne.

## Macierz wymagań i testów hostingu

| Obszar | Wymaganie i sprawdzenie na koncie |
|---|---|
| PHP HTTP i CRON | Preferowana aktualna poprawka 8.4 w obu trybach. Laravel 13 tylko po przejściu diagnostyki i `composer check-platform-reqs` na równoważnym runtime w CI. Rozbieżne wersje CLI/SAPI raportować. Zmiana preferowanego runtime wymaga decyzji. |
| Rozszerzenia PHP | Ctype, cURL, DOM, Fileinfo, Filter, Hash, Mbstring, OpenSSL, PCRE, PDO, Session, Tokenizer, XML, PDO MySQL. Aplikacja używa Intl i GD z WebP/JPEG/PNG albo zgodnego Imagick. Sprawdzić wyłączone funkcje, możliwość zapisu i OPcache. Dodatkowe wymagania zależności porównać z artefaktem. |
| Limity PHP i FS | Sprawdzić `memory_limit`, `max_execution_time`, `upload_max_filesize`, `post_max_size`, liczbę plików, katalog tymczasowy, inode, dysk, `open_basedir`, współbieżność i retencję logów. Początkowa bramka 128 MiB PHP i 30 s dla żądań oraz 16 MiB POST dla pojedynczych uploadów. Zweryfikować próbą przetworzenia pliku, ustalić większy limit lub bezpieczną obsługę obrazów w kolejce po pomiarze. |
| MySQL i phpMyAdmin | MySQL 8.0.16+ (preferowane 8.4 LTS), InnoDB, `utf8mb4`, `CHECK`, indeksy FULLTEXT, zapytania potrzebne kolejce. Potwierdzić wersję z `SELECT VERSION()`, limit połączeń, limit importu rozmiaru/czasu, prawa DDL potrzebne instalatorowi i operacyjne DML. Test importu nowego schematu oraz aktualizacji bez nadpisywania danych. |
| WWW | Apache-kompatybilne `.htaccess`, indeks PHP, przekazywanie ścieżek do publicznego front controllera, obsługa nagłówków i istniejące reguły przekierowań. HTTPS i stabilna domena. Próba w rzeczywistym podkatalogu z istniejącą stroną, kontrola symlinków i `open_basedir`. |
| Domena i pliki | Możliwość bezpiecznego odczytu prywatnego katalogu rodzeństwa docroot przez PHP oraz zapisu tylko w niezbędnych ścieżkach. Dwie różne aplikacje mogą działać w tym samym koncie systemowym, więc wzajemna izolacja procesów zależy od AZ.pl i planu. |
| Zadania | Mechanizm AZ.pl, w tym `cron-5min.php`, testowany na tym samym pakiecie. Prywatny trigger, limit czasu i liczby procesów, zbieżny kod i PHP oraz poprawne ścieżki. Pomiar co najmniej trzech kolejnych przebiegów, test overlap, przerwania i nadrobienia porcji. |
| Sieć i SMTP | Sprawdzić wychodzący HTTPS z walidacją certyfikatu, DNS, operatorów płatności, usługi fakturowe i SMTP z TLS. Ustalić dopuszczone porty i limity wysyłki, SPF/DKIM/DMARC w uzgodnieniu z właścicielem domeny. Produkcja wspólna działa w ramach uprawnień poinstalacyjnych. |
| Dostęp i kopie | Upload plików przez FTP/FTPS zgodny z planem, preferuj FTPS z kontrolą certyfikatu. Test rename, nadpisywania po odseparowaniu katalogów, rozpakowania lokalnego, kopii DB i odtworzenia bez SSH. Publiczne umieszczenie ZIP nie jest krokiem instalacji. |

Bramka bezpieczeństwa zatrzymuje instalację, jeśli konto nie pozwala oddzielić publicznych i prywatnych plików lub zabezpieczyć CRON. Bramka zgodności zatrzymuje instalację przy niespełnionych wymaganiach PHP, MySQL, rewrite lub praw importu. Właściciel wybiera odpowiedni plan albo zatwierdza obsługiwaną zmianę po próbie. Zakres funkcji portalu pozostaje celem komercyjnym, a prace dzielone są na krótkie operacje.

## Układ na koncie i .htaccess

```text
katalog-konta/
  DOCROOT-WARSZAWA/       # istniejąca strona i jej pliki
    ogloszenia/          # tylko publiczny index.php, .htaccess i assety portalu
  warszawa-private/      # osobny kod + vendor, .env, storage, cache i logi
    releases/
    shared/
    ops/                 # prywatna diagnostyka/CRON
```

Nazwy są wzorcem, a prawdziwe ścieżki poda panel AZ.pl i potwierdzi diagnostyka. Front controller odwołuje się po zatwierdzonej ścieżce do prywatnego kodu. Powiązać storage po konfiguracji aplikacji. Jeśli symlinki są ograniczone, użyć zwykłych prywatnych katalogów i kontrolowanego wskaźnika wydania zamiast publicznego linku do kodu. Publiczny `.htaccess` wewnątrz `ogloszenia/` ma routing do lokalnego `index.php` dla plików i katalogów nieistniejących, blokady ukrytych artefaktów i kontrolę wykazu katalogu w sposób dopuszczony przez AZ.pl. Reguła nie powinna próbować obsługiwać ścieżek poza prefiksem. Testować zarówno obecne rewrite rodzica, jak i błędy 403/500 wynikające z niedozwolonych dyrektyw. [Próby tras i wdrożenia](DEPLOYMENT.md)

## CRON i limity obciążenia

Paczka zawiera cienki `cron-5min.php` i prywatny runner. Podłączyć cienki plik w miejscu zgodnym z instrukcją AZ.pl, po potwierdzeniu modelu wywołania. W preferowanym wariancie CLI działanie wymaga `PHP_SAPI === 'cli'`, z ustalonymi ścieżkami i wersją. Stan i zdarzenia CRON trzymane są prywatnie. Jeżeli AZ.pl wymaga pliku pod mapowanym adresem www, oddzielić go od głównej strony i potwierdzić wywołanie w kontrolowanej strefie, z udokumentowanym ograniczeniem źródła i uwierzytelnieniem mechanizmu platformy. Test HTTP z zewnątrz ma dać 403/404 bez side effects. Sam parametr URL nie upoważnia do uruchomienia. Jeżeli mechanizm wymaga zmiany głównego docroot lub pozostawienia publicznego wyzwalacza, uzgodnić zgodną izolowaną lokalizację mechanizmu z AZ.pl przed wydaniem.

Jeden przebieg przejmuje lease w MySQL, uruchamia zadania należne i przetwarza ograniczoną liczbę elementów kolejki, bez stałego workera. Parametry startowe do pomiaru to jeden proces, do 20 zadań i 45 s okna przy zgodnych limitach hostingu. Kolejka odmawia nowej rezerwacji przed końcem budżetu i pilnuje per-job timeoutów I/O. Hard timeout musi być wspierany przez konfigurację CRON albo potwierdzony limitem hostingu. Ustawić `retry_after` ponad maksymalny potwierdzony czas wykonania. Harmonogram należności nie opiera się na trafieniu w konkretną minutę, a TTL i idempotencja umożliwiają podjęcie zadania po awarii. Priorytety obejmują płatności i powiadomienia przed cięższymi agregacjami, z ochroną przed zagłodzeniem pozostałych zadań.

- Obraz re-encode w kolejce z limitem pikseli i pamięci, pojedynczy upload, warianty np. 320/640/1280 px, brak ślepego zwiększania rozdzielczości. Politykę usunięcia oryginału i TTL dobrać wg spraw.
- Żądania mają krótki czas i jedno nieutrwalane połączenie do MySQL. Unikać N+1, selekcjonować pola, stronicować po kluczu, wstępnie agregować statystyki. Pomiar peak connections i planów zapytań stanowi warunek odbioru.
- Blade i często czytane publiczne dane cache’ować w prywatnym katalogu. Zmiany polityk, publikacji i wycofań mają invalidację i ograniczony TTL. Płatności, uprawnienia, blokady i rezerwacje chronią transakcje, nawet gdy cache jest nieaktualny.
- Wiadomości prywatne używają odpytywania z kursorem i ETag z regulowaną częstotliwością oraz backoffem, bez WebSocket. Precyzyjny budżet narzuca test rzeczywistej liczby użytkowników, połączeń i błędów.
- SMTP ustawić przez bezpieczny formularz instalatora lub konfigurację prywatną. Test wysyła do jawnie wybranego adresu kontrolnego. Retry, limity i obsługa odbić respektują kontrakt dostawcy.

## Diagnostyka przed instalacją

Narzędzie z Etapu 22 pokaże wersje i wynik testów PHP HTTP i CRON, rozszerzeń, domeny i prefiksu, TLS, izolacji katalogów, praw zapisu, połączenia i uprawnień DB, importu, przetworzenia przykładowego obrazu, SMTP i stanu ostatniego prywatnego CRON. Raport ma status przejścia, blokady lub ostrzeżenia i krótką wskazówkę. Próby zapisu wykonują krótkotrwałe operacje wyłącznie w nowym obszarze i z bezpiecznym sprzątaniem. Przygotować weryfikację z adresu zewnętrznego dla plików wrażliwych i kontrolę read-only istniejącej strony.

Dostęp do narzędzia po TLS i losowym jednorazowym kluczu z prywatnego pliku, limity i brak szczegółów dla osób postronnych. Raport bez danych dostępowych, `.env`, ścieżek poza swoim zakresem i wywołanych poleceń. Po instalacji publiczna droga diagnostyczna zamknięta. Diagnostyka w panelu tylko dla administratora technicznego. [Procedura instalacji i aktualizacji](DEPLOYMENT.md)

## Karta odbioru przed wdrożeniem na AZ.pl

Do odbioru infrastruktury zebrać nazwę i wariant pakietu, datę, wersje PHP HTTP i CRON, dokładny silnik oraz wersję SQL, a także wynik izolacji, routingu i testu połączeń wychodzących. Minimalny dowód to odpowiednie instrukcje AZ.pl i zanonimizowane wyniki prób na koncie testowym. Weryfikacja przez samą dokumentację operatora nie potwierdza wersji ustawionej na konkretnym koncie.

1. Porównać odpowiedzi istniejącej strony i podkatalogu przed i po próbie. W podkatalogu potwierdzić żądania GET i POST, przekierowanie z zapytaniem, skompilowany zasób oraz lokalne przekazanie do front controllera. Potwierdzić 403/404 dla prywatnych plików i brak przejęcia ścieżek aplikacji głównej.
2. Zapisać konfigurację mechanizmu `cron-5min.php` z instrukcji AZ.pl, bez pełnych ścieżek i sekretów. Potwierdzić rzeczywiste wywołania, blokadę podwójnego startu oraz brak skutków wywołania publicznego. Jeśli operator nie oferuje bezpiecznej drogi w tym pakiecie, odbiór infrastruktury pozostaje otwarty.
3. Na osobnej bazie wykonać import, sprawdzenie uprawnień, próbę przetworzenia obrazu i pomiar zasobów. Przeprowadzić próbę SMTP oraz dostępności sandboxów operatorów. Zachować tylko wyniki bez danych dostępowych.
4. Przed Etapem 22 powtórzyć próby z gotową paczką i przećwiczyć aktualizację po przerwanym imporcie, odtworzenie i uzgodnienie płatności.

Ponowna próba audytu Etapu 01 z 2 grudnia 2026 zwróciła `CONNECT 403` dla `pomoc.az.pl`. Konfiguracja działającego środowiska nadal pomija tę domenę. Stan wszystkich prób na koncie AZ.pl pozostaje **do potwierdzenia**.

## Wynik przygotowania w Etapie 03

Koncepcja D została zaakceptowana. Implementacja i CI mogą działać w środowisku testowym przed potwierdzeniem parametrów pakietu. To potwierdzenie pozostaje bramką instalacji na rzeczywistym koncie AZ.pl.

Podano cztery artykuły pomocy AZ.pl o parametrach, CRON, interpreterze w `.htaccess` i `php.ini`. Każde żądanie w Codex zakończyło się odpowiedzią proxy `CONNECT 403`. Wymagania Laravel 13 odczytano ze źródła dokumentacji dostawcy. [Parametry AZ.pl](https://pomoc.az.pl/kategorie/parametry-techniczne-uslug-hostingowych-w-az/) · [CRON](https://pomoc.az.pl/kategorie/jak-korzystac-z-mechanizmu-cron-w-nowym-az-pl/) · [Interpreter](https://pomoc.az.pl/kategorie/ustawienie-interpretera-za-pomoca-htaccess/) · [PHP ini](https://pomoc.az.pl/kategorie/php-ini-jak-uzywac-pliku-konfiguracyjnego-php/) · [Laravel](https://github.com/laravel/docs/blob/13.x/deployment.md)

Runner CLI używa PCNTL do twardego limitu pojedynczej próby w trybie partii. Tryb bez PCNTL pobiera najwyżej jedno zadanie i korzysta z limitów PHP, MySQL i transportu SMTP. Gdy dostępny jest izolowany harmonogram CLI, można wskazać prywatny runner. Opcjonalny stub `cron-5min.php` korzysta z tej samej logiki i odrzuca każde żądanie HTTP. Ponowna próba otwarcia stron AZ.pl na Etapie 05 zakończyła się blokadą proxy `CONNECT 403`. [Procedura diagnostyczna](HOSTING_DIAGNOSTICS.md) · [Próba ZIP](INSTALLATION_AZ_PL.md) · [Cykl ogłoszeń](LISTING_LIFECYCLE.md)

## Konta na współdzielonym hostingu

Etap 04 używa tej samej bazy do kont, szyfrowanych sesji i kolejki pocztowej. Limit zdjęcia profilu to 2 MB, a rzeczywisty limit jest ograniczony przez konfigurację PHP. Proces PHP potrzebuje obsługi GD z zapisem WebP oraz zapisu w prywatnym storage. Pocztę i OAuth testuje się z faktyczną konfiguracją przed wdrożeniem. Pierwszy administrator korzysta z HTTPS pod prefiksem portalu. [Diagnostyka](HOSTING_DIAGNOSTICS.md) · [SMTP](SMTP_CONFIGURATION.md)

## Katalog i wyszukiwarka w Etapie 06

Paczka Etapu 06 używa InnoDB, `FULLTEXT`, indeksów złożonych oraz funkcji `ST_Distance_Sphere`. Aktualizacja dodaje indeksy i osobną projekcję tekstu i atrybutów. Przed podmianą plików należy sprawdzić w phpMyAdmin limit importu oraz zapas miejsca na indeksy i przebudowę tabeli ogłoszeń. Po imporcie prywatny CRON uzupełnia projekcję po 25 ofert. Na koncie docelowym pozostają do sprawdzenia limity importu, prywatny CRON, poczta, liczba połączeń oraz czasy popularnych zapytań. [Aktualizacja](UPGRADE_STAGE_05_TO_06.md) · [Benchmark](SEARCH_BENCHMARK.md) · [Konfiguracja map](MAP_INTEGRATION.md)

## Komunikacja w Etapie 07

- Aktywne rozmowy używają kursora i krótkich żądań HTTPS. Częstotliwość dla rozmów, skrzynki i nagłówka ustala administrator. Odpytywanie w tle jest wstrzymywane, a błędy wydłużają odstęp.
- Baza MySQL przechowuje wiadomości, liczniki, preferencje i kolejkę. Cache ustawień korzysta z lokalnych plików. Prywatne załączniki wymagają GD z WebP, zapisu pod `storage/app/private/message-images` i dostępu aplikacji poza katalogiem publicznym.
- Poczta, retencja i powiadomienia masowe działają partiami w CRON. Kontrola z wyłączonymi funkcjami PCNTL wykorzystuje to samo wejście `cron-5min.php`. Administrator widzi stany SMTP w panelu. Rzeczywista częstotliwość zależy od konfiguracji pakietu.
- Przed instalacją na pakiecie AZ.pl trzeba sprawdzić prywatny katalog i `open_basedir`, PHP 8.4 wraz z CLI, WebP i Fileinfo, wersję i limity MySQL, rewrite, import SQL, harmonogram, SSL oraz konfigurację SMTP. Próba wydania obejmuje FTPS i phpMyAdmin w odizolowanym środowisku testowym.

[Instalacja](INSTALLATION_AZ_PL.md) · [Kolejka](NOTIFICATION_QUEUE.md) · [Wyniki i ograniczenia](AUDYT_ETAPU_07.md)

## Katalog firm Etapu 08

Katalog korzysta z InnoDB, FULLTEXT, istniejącego cache plikowego, GD/WebP, prywatnego katalogu i kolejki MySQL. Przyrost SQL zmienia tabele rozmów i ofert oraz tworzy schemat firm. Na kopii trzeba sprawdzić czas przebudowy tabel, miejsce i limity importu phpMyAdmin. Wydawanie zdjęć i podkatalog używają istniejącego układu Apache, a krótki CRON agreguje i usuwa dane partiami. Dokumenty pomocy AZ.pl o parametrach, CRON i interpreterze oraz oficjalna oferta ponownie zwróciły odmowę proxy CONNECT 403 w środowisku roboczym 3 grudnia 2026. Faktyczna zgodność pakietu pozostaje otwarta. [Aktualizacja](UPGRADE_STAGE_07_TO_08.md) · [Benchmark firm](COMPANY_BENCHMARK.md)

## Etap 09 · giełda

Wymagany MySQL 8.0.16 lub nowszy, PHP 8.4, GD z WebP i zapis w prywatnym storage. Wersje ofert i uprawnienia wykorzystują transakcje InnoDB. WebSocket, Redis, Node.js i Composer nie są potrzebne na hostingu docelowym. Kompilacja i produkcyjny vendor są przygotowywane w CI.

Giełda korzysta ze wspólnego `cron-5min.php`. Dopasowania mają partie i limit czasu, a wiadomości zachowują odpytywanie skonfigurowane w Etapie 07. Konfiguracja map i SMTP pozostaje prywatna. Kontrolę Apache i MySQL traktuj jako próbę techniczną. Limity zasobów i konfigurację mechanizmu AZ.pl potwierdza się oddzielnie na docelowym pakiecie. [Aktualizacja](UPGRADE_STAGE_08_TO_09.md)

Ponowna próba otwarcia artykułu o CRON 3 grudnia 2026 zakończyła się odpowiedzią proxy `CONNECT 403`. Zachowano osobną diagnostykę i listę parametrów do potwierdzenia na rzeczywistym pakiecie. [Instrukcja CRON AZ.pl](https://pomoc.az.pl/kategorie/jak-korzystac-z-mechanizmu-cron-w-nowym-az-pl/)

## Etap 10 · płatności i dokumenty

Zaprojektowano płatności i KSeF na krótkich żądaniach zewnętrznych w trwałej kolejce MySQL, z lokalnym cache i prawami PHP do prywatnego katalogu dokumentów. Dompdf działa w PHP i używa lokalnych fontów. KSeF korzysta z DOM, XMLWriter, OpenSSL, lokalnego schematu oraz wychodzącego HTTPS. Do czynności wdrożeniowych wystarczają FTPS, phpMyAdmin i przeglądarka. CI testuje w osobnym Apache pod `/ogloszenia/`, bez zmiany strony głównej domeny.

Ponowna próba odczytu pomocy AZ.pl 4 grudnia 2026 zwróciła `CONNECT 403`. Na koncie docelowym pozostają do sprawdzenia limity DDL i MySQL, CA zewnętrznych połączeń, mapowanie `cron-5min.php` oraz połączenia z operatorami, KSeF i SMTP. [Pomoc AZ.pl](https://pomoc.az.pl/) · [Aktywacja produkcyjna](PRODUCTION_PAYMENT_CHECKLIST.md)

## Etap 11 i monetyzacja pod /ogloszenia/

Paczka CI zawiera zależności Composer, skompilowane zasoby i pliki SQL dla MySQL 8.0+. Produkcja wymaga właściwego PHP 8.4 z rozszerzeniami diagnostyki. Instalacja i aktualizacja korzystają z FTPS i phpMyAdmin. Cennik działa pod `/ogloszenia/cennik/`. Harmonogram używa istniejącego chronionego wejścia PHP CLI `cron-5min.php`. Obsługuje dzienne agregaty i krótkie partie promocji bez stałego procesu. Czas przyznania jest sprawdzany także przy odczycie.

Konfiguracja PHP i CRON konkretnego konta AZ.pl wymaga uruchomienia diagnostyki. Proxy zwróciło 403 przy ponownym odczycie publicznej pomocy AZ.pl. Próby w kontenerze Apache pod subkatalogiem sprawdzają układ plików i reguły dostępu przed weryfikacją hostingu. [Diagnostyka](HOSTING_DIAGNOSTICS.md) · [Aktualizacja](UPGRADE_STAGE_10_TO_11.md)

## Etap 12 · reklamy i krótkie przetwarzanie

Emisja używa istniejącej ścieżki PHP 8.4 /ogloszenia/. Obrazy wymagają GD z WebP, JPEG i PNG. CRON odświeża agregaty i usuwa dzienne skróty w małych partiach. Dla aktualizacji sprawdź czas DDL i phpMyAdmin na kopii bazy. Ponowna próba dostępu do oficjalnej pomocy AZ.pl w Etapie 12 zwróciła status proxy 403. [Pomoc AZ.pl](https://pomoc.az.pl/) [Aktualizacja](UPGRADE_STAGE_11_TO_12.md)
