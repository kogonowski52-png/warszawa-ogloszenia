# System ogłoszeń

Ogłoszenie ma wewnętrzny klucz MySQL, stabilny ULID w adresie i slug od tytułu. Właściciel wynika z sesji i jest weryfikowany przy zapisie. Przypisanie przedsiębiorstwa wymaga konta firmowego i świadomego wyboru w formularzu. Publiczna karta może zawierać nazwę firmy, rodzaj konta i link do publicznego profilu.

Kreator pod `/ogloszenia/dodaj` prowadzi od kategorii i rodzaju przez opis, parametry, zdjęcia, cenę i lokalizację do podglądu, wariantu i wysłania. Szkic jest zapisywany w MySQL i można go wznowić z panelu. Ponowienie żądania utworzenia korzysta z tego samego klucza. Numer wersji chroni pracę z kilku kart. Przy ważnych danych kreator zapisuje zmiany automatycznie, a przy błędzie pozostawia pola na ekranie. Formularze mają tryb zapisu bez JavaScriptu.

W katalogu wyświetlane są dostępne oferty publiczne. Wariant pod bezpośrednim adresem obsługuje podgląd gościa i jest wykluczony z katalogu oraz mapy. Przy zmianie slugu ten sam identyfikator przekierowuje na nowy adres. Zakończony, wygasły lub usunięty publiczny adres zwraca stronę 410 bez danych sprzedawcy. Adres niedostępnego szkicu zwraca 404. [Cykl ogłoszenia](LISTING_LIFECYCLE.md)

Numer telefonu służy wyłącznie do kontaktu pod warunkiem wyraźnego wyboru właściciela. Zweryfikowany użytkownik odkrywa go kontrolowanym żądaniem i dostaje link `tel:`. Publiczna karta nie renderuje numeru ani prywatnego e-maila. Ulubione gościa zapamiętują się w sesji i są scalane z kontem po zalogowaniu. Zapisane niedostępne oferty mają uproszczony stan. [Prywatność](SECURITY.md)

Strona główna grupuje rzeczywiste oferty, pomijając powtórzenia kart w obrębie widoku. Układ D rezerwuje klucze powierzchni reklamowych przez komponent wyświetlany po dostarczeniu kampanii. Wydanie nie włącza kodu AdSense i nie nadaje zwykłym ofertom etykiety promowania. [Reklamy](AD_PLACEMENTS.md)
