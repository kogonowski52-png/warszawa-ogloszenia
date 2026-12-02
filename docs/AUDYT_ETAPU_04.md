# Audyt wykonania Etapu 04

Baza prac to commit `d70f496` z PR #2. Zarówno PR #1 z koncepcją D, jak i PR #2 z fundamentem miały pomyślne kontrole i pozostawały szkicami. Etap 04 powstał na gałęzi `etap-04/konta-i-uprawnienia`. [PR #1](https://github.com/kogonowski52-png/warszawa-ogloszenia/pull/1) · [PR #2](https://github.com/kogonowski52-png/warszawa-ogloszenia/pull/2)

## Funkcje

| Obszar | Dostarczona funkcja |
|---|---|
| Rejestracja i dostęp | Konto prywatne lub firmowe, zapis wersji dokumentów, weryfikacja e-mail, ponowna wysyłka, logowanie i wylogowanie, zapamiętanie, limity, odzyskiwanie i zmiana hasła lub adresu. |
| Google i 2FA | Socialite ze stanem i PKCE, rejestracja po zgodach, jawne powiązanie i odłączenie, TOTP, QR, jednorazowe kody i reautoryzacja. |
| Panel konta | Profil i kontakt, zdjęcie WebP, preferencje lokalizacji, prywatność, zgody, powiadomienia, lista i odwołanie sesji, konta powiązane, eksport i zamknięcie z anonimizacją. |
| Publiczny profil i firma | Kontrolowana widoczność, licznik i publiczne oferty. Odrębne dane firmy, walidacja NIP, logo i status weryfikacji. |
| Administracja | Własny układ D, lista i filtry z paginacją, szczegóły i historia, decyzje statusu, unieważnienie sesji, role, delegacje, audyt i pierwszy superadministrator z obowiązkowym 2FA. |
| Poczta | Szyfrowana kolejka MySQL, SMTP, responsywny HTML i tekst. Wiadomości aktywacyjne, powitalne, resetujące oraz związane ze zmianami bezpieczeństwa i administracji. |

[Uwierzytelnianie](AUTHENTICATION.md) · [Role](ROLES_PERMISSIONS.md) · [Prywatność](USER_DATA_PRIVACY.md) · [Sesje i pierwszy administrator](ACCOUNT_SECURITY.md)

## Migracje i paczka

Laravel 13.45.0, PHP 8.4.28 i MySQL 8.4.13 w pełnej próbie. Integracja Google korzysta z Socialite 5.33.0, kody TOTP z Google2FA 9.1.0, a QR z BaconQrCode 3.1.1.

Do trzech zachowanych migracji Etapu 03 dochodzi `2026_12_02_000004_create_account_security.php`. Dodaje kolumny istniejących użytkowników, profile, firmy, sesje, powiązania Google, tokeny, kody odzyskiwania, zgody, zdarzenia, zamknięcia, delegacje i blokadę inicjalizacji. Oba warianty instalacji korzystają z tej samej definicji zmian. [ERD](DATABASE.md) · [SQL aktualizacji](UPGRADE_STAGE_03_TO_04.md)

## Wyniki i dowody

- PHPUnit na rzeczywistym MySQL zaliczył 25 testów i 285 asercji. Obejmują stare testy katalogu, nowe ścieżki kont, bazodanową sesję, RBAC, prywatność, upload oraz wygasanie i ponowne użycie kodów.
- Playwright zaliczył 24 testy pod `/ogloszenia/` po HTTPS. Macierz obejmowała 320, 390, 768 i 1440 px, a przepływy używały rzeczywistej kolejki i SMTP w Mailpit. Sprawdzono rejestrację, weryfikację, odzyskiwanie, odwołanie sesji, jednorazową inicjalizację superadministratora z TOTP i blokadę konta po reautoryzacji wraz ze wpisem w audycie. Galeria zawiera 21 zrzutów formularzy i paneli.
- Aktualizacja zachowała identyfikator konta, wartość hasła w bazie, rolę i ofertę z Etapu 03. Ten sam SQL przeszedł czystą instalację i aktualizację również na MySQL 8.0.46.
- Regresja prototypów A–D zaliczyła 116 testów. W etapie zachowano oryginalne prototypy i ich workflow.
- Pierwsza próba rozpakowania ujawniła różnicę między sesją w pamięci a inicjalizacją sterownika MySQL. Poprawiono przekazanie kontenera Laravela i dodano regresję sprawdzającą zaszyfrowany ładunek oraz ogólny opis urządzenia.
- PHP lint, Pint, Larastan, audyt npm i kontrola platformy są częścią przebiegu paczki. Composer audit jest osobnym krokiem wymaganym na GitHub. [GitHub Actions](https://github.com/kogonowski52-png/warszawa-ogloszenia/actions?query=branch%3Aetap-04%2Fkonta-i-uprawnienia) · [Zrzuty](../artifacts/accounts/README.md)

## Odbiór środowiska i Etap 05

Próba infrastruktury używa Apache, TLS, MySQL i Mailpit, a przesłanie plików oraz import phpMyAdmin odtwarza lokalne kopiowanie i import SQL. Na faktycznym pakiecie AZ.pl pozostają do potwierdzenia konfiguracja SMTP i DNS poczty, projekt i callback Google, GD/WebP, PHP HTTP i CLI z PCNTL, izolacja prywatnych katalogów oraz rewrite. Dokumenty prawne wymagają weryfikacji przed otwarciem rejestracji. [SMTP](SMTP_CONFIGURATION.md) · [Google](GOOGLE_OAUTH.md) · [Instalacja](INSTALLATION_AZ_PL.md)

Etap 05 obejmuje cykl ogłoszenia, kreator z atrybutami, rewizje, moderację, publikację i wygaszanie oraz media ofert. [Harmonogram](ROADMAP.md)
