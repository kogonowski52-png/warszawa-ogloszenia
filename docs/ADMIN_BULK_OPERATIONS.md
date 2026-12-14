# Operacje zbiorcze administracji

Na liście ogłoszeń zaznacz oferty, podaj uzasadnienie i otwórz właściwy podgląd. Zwykła decyzja moderacyjna obejmuje do 20 ofert w jednej transakcji. Wygaśnięcie podglądu, utrata uprawnień lub zmiana rekordu przerywają zapis tej decyzji.

## Przeniesienie kategorii

W sekcji przeniesienia wskaż kategorię docelową. Do zaznaczeń można dołączyć identyfikatory z innych stron, do 200 rekordów. Zgodne identyczne klucze atrybutów przypisują się automatycznie. W razie potrzeby podaj mapowanie `klucz_docelowy=klucz_zrodlowy`, po jednej parze w wierszu. Sprawdzenie obejmuje typy, jednostki, wartości słowników, zależności i pola wymagane, lokalizację, zdjęcia, właściciela, limity, zakres płatności i promocji. Dane z poprzedniej kategorii zachowuje migawka i pola nadal zgodne z nową kategorią.

Podgląd jest związany z operatorem i wersją sesji i jest ważny 30 minut. Po potwierdzeniu z 2FA i świeżą reautoryzacją kolejne kliknięcie przetwarza maksymalnie osiem pozycji, a następne wznawia pracę. Każdy zapis blokuje właściwe rekordy, sprawdza stan i wersję oraz raportuje osobno zapis, pominięcie i błąd. Ponowne jednoczesne potwierdzenie zachowuje pojedynczy wynik dla oferty. Raport CSV oraz wpis zbiorczy w audycie używają tego samego identyfikatora korelacji.

Publiczna oferta przechodzi ponowną moderację. Przy wznowieniu adres oparty na identyfikatorze i tytule zostaje zachowany, a wyszukiwarka uwzględnia docelową kategorię i parametry. AdSense wymaga decyzji dla zmienionej rewizji. Niezgodny zakup pozostawia ofertę bez zmian i wskazuje powód dla pracownika finansów. [Opłacone ogłoszenia](ADMIN_PAID_LISTINGS.md)
