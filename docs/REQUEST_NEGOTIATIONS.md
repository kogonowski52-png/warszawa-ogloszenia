# Negocjacje w istniejącym komunikatorze

Każda rozmowa negocjacyjna łączy zlecenie, firmę, właściciela firmy i jej ofertę. Otwarcie rozmowy tworzy kontekst w `message_threads` i dwóch dotychczasowych uczestników. Firma odpowiada przez skrzynkę firmową, a klient przez skrzynkę prywatną. Zachowane są limity, blokady, moderacja komunikacji i przypisanie pracownika do rozmowy.

Obie strony mogą przesyłać zdjęcia przez istniejący mechanizm `MessageFiles`. Linki do oferty i kosztorysu sprawdzają uprawnienia odpowiednią trasą konta. Rozmowy bezpośrednie do firm pozostają w oddzielnym kontekście z kluczem zlecenia równym zero. Odwołanie delegacji blokuje wysyłkę i odczyt na ścieżce firmowej po ponownym sprawdzeniu bieżących uprawnień.

Zmianę ceny lub zakresu wykonawca wysyła jako nową wersję przed wyborem. Zatwierdzona wersja jest zachowana w wyborze. Po wyborze strony mogą uzgodnić datę oddzielnie lub zrezygnować i wrócić do otwartego zlecenia.
