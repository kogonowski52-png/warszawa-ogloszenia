# Zdjęcia i prywatne pliki

Zdjęcie JPG, PNG lub WebP przechodzi limit pliku, rozpoznanie rzeczywistego MIME i zawartości, sprawdzenie wymiarów i budżetu pamięci oraz dekodowanie GD. Pola i nazwy plików klienta są niezaufane. Skrypty, aktywny SVG i HTML są odrzucane. Warianty 360, 760 i 1440 px wykorzystują losowy klucz, zapis do WebP i usunięcie danych EXIF. Na serwerze z PHP EXIF orientację JPEG odczytuje się przed konwersją. Kreator pozwala też obrócić zdjęcie ręcznie.

Pliki trafiają pod `storage/app/private/listing-images/`. Właściciel i uprawniony moderator używają tras prywatnych. Publiczny dostęp sprawdza aktualny stan oferty, czas i powiązanie konkretnego zdjęcia. Szablon używa `srcset`, leniwego ładowania dalszych obrazów i galerii z klawiaturą.

Domyślny limit pojedynczego pliku wynosi 2 MiB i może być zmniejszony przez PHP. Limit kategorii i konta oraz łączna przestrzeń są sprawdzane pod blokadą użytkownika. Domyślna liczba to 12, a polityka pozwala ustawić do 30. Usunięte warianty pozostają prywatne na czas odczytu historii i są czyszczone po siedmiu dniach. CRON opróżnia ograniczone partie i sprawdza jeden segment katalogu. [Cykl i CRON](LISTING_LIFECYCLE.md)
