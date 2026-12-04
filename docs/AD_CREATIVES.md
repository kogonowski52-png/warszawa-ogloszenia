# Kreacje i biblioteka

Kreator przyjmuje statyczne JPG, PNG i WebP do 3 MB oraz 5 megapikseli. Dekoder porównuje MIME i typ pliku, sprawdza ograniczenia proporcji, ładuje obraz i koduje wynik do WebP z limitem bajtów. Nowy obraz pozbawiony jest metadanych źródła. Prywatny plik ma losowy klucz i odcisk SHA-256. Karta natywna może zawierać sam tekst.

Przeglądanie prywatnego pliku wymaga właściciela, właściwego pracownika firmy lub uprawnienia moderatora. Publiczny obraz wymaga krótkiego biletu i aktualnej emisji. Tekst i alternatywa obrazu są renderowane jako treść. Adres HTTPS jest częścią wersji, a aplikacja po stronie serwera nie pobiera strony docelowej. [Sprawdzenie adresu](AD_CLICKS.md)

Kreator statyczny w przeglądarce składa prostą grafikę z danych formularza, zdjęcia, logo, szablonu i koloru. Podgląd Canvas zapisuje plik WebP lub PNG do pola materiału. Serwer stosuje ten sam dekoder i moderację do obrazu z kreatora i własnego pliku. PHP obsługuje wynik, a producent grafiki działa w przeglądarce.

Reklama natywna może zawierać osobne logo. Logo i główne zdjęcie mają oddzielne klucze prywatne. Zatwierdzona wersja obejmuje obydwa materiały.
