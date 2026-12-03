# Prywatne wiadomości o ogłoszeniach

Na publicznej ofercie wybierz **Napisz wiadomość**. Gdy potrzebne jest zalogowanie, portal zachowuje adres powrotu do konkretnej oferty. Zweryfikowane konto nawiązuje jeden kontakt z ogłoszeniodawcą w ramach danej oferty. Właściciel widzi wątek po pierwszej wiadomości. Wątek zachowuje tytuł historyczny, a aktywna oferta pokazuje aktualny publiczny tytuł, cenę, lokalizację, status i miniaturę. Po utracie publicznej dostępności panel pokazuje stosowny status.

W skrzynce można szukać ogłoszenia, nazwy rozmówcy i treści we własnych wątkach. Filtry obejmują aktywne, nieprzeczytane, ważne i archiwum. Można odpowiadać na wybraną wypowiedź, kopiować, wysyłać kilka zdjęć, wyciszać powiadomienia i przywracać archiwum. Lista na telefonie zapamiętuje przewinięcie. Widok rozmowy ma odrębną nawigację, a pole odpowiedzi dostosowuje się do klawiatury ekranowej.

**Wysłano** oznacza zapis w MySQL potwierdzony przez serwer. **Przeczytano** oznacza, że uczestnik udostępnił kursor odczytu podczas oglądania rozmowy. Oznaczenie rozmowy jako nieprzeczytanej jest prywatne dla konta i nie cofa potwierdzenia po drugiej stronie. Archiwizacja dotyczy jednej skrzynki. Nowa wiadomość przywraca wątek do aktywnych. Wyciszenie zachowuje wiadomości i licznik skrzynki oraz pomija nowe powiadomienia z tego wątku.

## Skrzynka przedsiębiorcy

Użytkownik firmowy zarządza własnymi odpowiedziami i widzi zapytania ze wszystkich swoich ofert. Statystyki za 30 dni obejmują liczbę zapytań z co najmniej jedną wiadomością, odsetek odpowiedzi właściciela, średni odstęp do pierwszej odpowiedzi oraz najczęściej kontaktowane oferty. Unikalność wątku oznacza, że kolejne wiadomości w tym samym wątku są częścią jednego zapytania. Relacja `company_id` pozwala powiązać wątek z profilem firmy. Ewentualna współdzielona skrzynka będzie wymagała jawnej delegacji uczestnictwa.

## Zachowanie przy utracie połączenia

Przeglądarka zachowuje klucz próby wysłania i dokładną treść oraz identyfikatory zdjęć do ponowienia. Ponowienie po utracie odpowiedzi serwera zwraca wcześniej zapisaną wiadomość. Miejsce w rozmowie przydziela transakcja MySQL. Przy zmianie aktywności, ukrytej karcie lub błędzie klient odracza następne odpytywanie, a przy ponownym połączeniu wznawia pobieranie od kursora. Wartości domyślne to 7 sekund dla otwartej rozmowy, 45 dla skrzynki i 60 dla liczników w nagłówku. Odczyty poza rozmową nie ściągają jej historii. Administrator może zmienić odstępy. [Architektura](ARCHITECTURE.md) · [Prywatność](MESSAGING_SECURITY.md)
