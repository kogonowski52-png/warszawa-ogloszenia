# Architektura niezależnych instalacji

Oba portale korzystają z jednego wydania Laravel. Profil wybiera stałe adresy domyślne, identyfikator, polską odmianę nazwy, lokalizację referencyjną, nazwę ciasteczka i oznaczenia marki. Katalog referencyjny jest budowany dla wybranego profilu. Konfiguracja wyglądu i administracji zapisuje się w bazie tej instalacji.

| Zasób | Warszawa Usługi | Xostroleka.pl |
|---|---|---|
| Adres | `https://warszawa-uslugi.pl/ogloszenia/` | `https://xostroleka.pl/` |
| Profil | `warszawa` | `ostroleka` |
| Ciasteczko sesji | `warszawa_uslugi_session`, ścieżka `/ogloszenia/` | `xostroleka_session`, ścieżka `/` |
| Baza, użytkownik MySQL, APP_KEY, prywatne pliki, cache i CRON | Własne | Własne |

Aplikacja sprawdza identyfikator instalacji przy żądaniach i podczas CRON. Nie korzysta z wyboru dzierżawcy zależnego od niezaufanego nagłówka HTTP. W podglądzie właścicielskim reverse proxy kieruje wyłącznie określone ścieżki do dwóch niezależnych backendów. Przy produkcyjnych domenach oba portale działają na własnych katalogach głównych i konfiguracjach AZ.pl. [Instalacja](ROOT_AND_SUBDIRECTORY_DEPLOYMENT.md)
