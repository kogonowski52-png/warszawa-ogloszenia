# Audyt Etapu 13

## Pochodzenie kodu

Prace odtworzono z gałęzi etap-12-system-reklamowy, commit 73f8f05d9d007dcb2eae3a416f924e6eb8781ca5, PR #11. W aktywnym środowisku sprawdzono drzewo, gałęzie, commity, reflog, stash, nieosiągalne obiekty i dostępne pliki. GitHub zwrócił historię do Etapu 12 oraz zero przebiegów gałęzi Etapu 13. Brak oryginalnego kodu roboczego i archiwum potwierdził właściciel. Pełną specyfikację dostarczył przed odtworzeniem. Kolejne commity zabezpieczają pracę na gałęzi etap-13-adsense-cmp.

## Zakres odbioru

Przebieg Fundament Laravel sprawdza statyczną jakość, PHPUnit, dotychczasowe scenariusze aplikacji, MySQL 8.0 i 8.4, świeży ZIP pod Apache, migrację z zachowaniem rozliczeń, prywatność i benchmark. Przebieg Prototypy obejmuje pełną wcześniejszą macierz A–D. Etap 13 dodaje kontrolę zgód, ograniczeń tras i wersji treści, fallback, pomiary widoków, oddzielny raport Google oraz retencję i ponowną odbudowę projekcji.

Produkcja startuje z wyłączonymi AdSense, płatnościami i KSeF. Dane demonstracyjne istnieją tylko w bazie podglądu. Konfiguracja rzeczywistego CMP, hostingu AZ.pl oraz konto Google wymagają osobnego odbioru.

[Instrukcja AdSense](ADSENSE.md) · [Zgody i CMP](CMP.md) · [Aktualizacja](UPGRADE_STAGE_12_TO_13.md)
