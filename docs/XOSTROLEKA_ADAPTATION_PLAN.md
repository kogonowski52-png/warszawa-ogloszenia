# Plan adaptacji Xostroleka.pl

Xostroleka.pl jest pierwszym planowanym wdrożeniem produkcyjnym. Obecna praca obejmuje profil, niezależną instalację próbną i katalog referencyjny Ostrołęki oraz wybranych pobliskich miejscowości. Grafika przedstawia ilustrację inspirowaną Narwią. [Profil i źródła danych](PORTAL_PROFILES.md)

1. Ustal inwentarz aktualnej witryny z właścicielem i wykonaj zweryfikowaną kopię bazy oraz plików.
2. Na odizolowanej instalacji uzgodnij mapowanie kont, ogłoszeń, zdjęć, lokalizacji, przekierowań i stanów zgód. Zweryfikuj podstawę przetwarzania danych oraz zgodność rozliczeń.
3. Przeprowadź próbny import i kontrolę poprawności oraz zmierz czas operacji przy planowanym ograniczeniu zapisów.
4. Zweryfikuj działanie pod docelowym hostingiem, uprawnienia MySQL, DNS, SMTP, CRON i ustawienia ochrony danych.
5. Przed przełączeniem uzyskaj zgodę operatora na migrację danych, adresy i plan powrotu do poprzedniego wydania.

Warszawa Usługi zachowuje osobną bazę i wdrożenie pod `/ogloszenia/`.
