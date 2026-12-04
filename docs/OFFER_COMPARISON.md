# Porównywanie wykonawców

Porównanie jest dostępne w panelu zlecenia. Na kartach widoczne są firma, logo, status weryfikacji, ocena i liczba opinii, typ wyceny, cena, zakres, termin, gwarancja, ważność, kosztorys, realizacje i rozmowa.

Klient sortuje po dacie, cenie wpisanej w ofercie, terminie lub ocenie. Cena oznacza cenę deklarowaną w rodzaju i podstawie wskazanej na karcie. Oznaczenia krótkiej listy i uwagi pozostają w `request_offer_notes` i są odczytywane przez ścieżkę właściciela. Długie porównanie jest stronicowane, a karty na małym ekranie układają się w kolumnie.

Wybór następuje po przejściu do podsumowania. Potwierdzenie zawiera numer rewizji. Próba wyboru po zmianie warunków kończy się konfliktem HTTP 409.
