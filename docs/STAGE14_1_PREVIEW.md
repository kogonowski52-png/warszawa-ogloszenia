# Podgląd Etapu 14.1

Użyj dwóch instalacji Laravel z odrębnymi bazami, `APP_KEY`, adresami i katalogami prywatnymi. Ustaw `PORTAL_PROFILE=ostroleka` dla katalogu głównego i `PORTAL_PROFILE=warszawa` dla prefiksu `/ogloszenia/`. Pierwszy profil używa cookie `xostroleka_session`, drugi `warszawa_uslugi_session`. Zasoby dla obu ścieżek korzystają z tego samego manifestu i własnego katalogu publicznego instalacji.

Uruchom `npm --prefix portal ci` oraz `npm --prefix portal run build` w środowisku budowania. Prześlij wynik `portal/public/build`, skopiuj pliki aplikacji zgodnie z instrukcją profilu i zastosuj migracje wyłącznie w bazach podglądu. Wyczyść cache aplikacji poleceniem `php artisan optimize:clear`. Publiczny katalog wskazuje na gotowe pliki budowania i front controller, a reverse proxy przekazuje protokół HTTPS oraz właściwy host.

W podglądzie demonstracyjnym działają istniejące konta testowe i odizolowane dane obu profili. Rzeczywisty obieg poczty oraz zakup odbywają się na osobnym stanowisku odbiorowym. Skrypt `stage14-1-ci.sh` uruchamia profil subkatalogu z Mailpit i płatnością testową oraz profil główny z czystą bazą. Dane logowania fixture są prywatne, a zrzut wiadomości ukrywa aktywny kod.

[Profile](ROOT_AND_SUBDIRECTORY_DEPLOYMENT.md) · [Podgląd bazy Etapu 14](STAGE14_PREVIEW.md) · [Aktualizacja](UPGRADE_STAGE_14_TO_14_1.md)
