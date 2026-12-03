# Zdarzenia powiadomień

Każde zdarzenie ma identyfikator typu, kategorię preferencji, odbiorcę i stabilny klucz źródła. Jedno źródło może utworzyć jeden wpis danego użytkownika. Referencje są identyfikatorami używanymi przez nazwane trasy, a payload poczty ogranicza się do danych potrzebnych w szablonie.

| Typ | Źródło i reguły |
| --- | --- |
| `message` | Zapis wiadomości w rozmowie. Dla aktywnego odbiorcy poza wyciszonym wątkiem. Odczyt lub wyciszenie przed SMTP zatrzymuje pocztę. |
| `listing.approved`, `listing.rejected`, `listing.changes` | Decyzja moderatora o rewizji. Odbiorcą jest właściciel. |
| `listing.published`, `listing.expiring`, `listing.expired`, `listing.renewed` | Operacja cyklu życia lub utrzymanie ogłoszeń. Klucz korzysta ze zdarzenia cyklu albo konkretnego terminu. |
| `favorite.status` | Zmiana statusu obserwowanej publicznej oferty. Odbiorców wylicza zadanie porcjami. |
| `search.match` | Nowa oferta wykryta przez proces alertu zapisanego wyszukiwania. Ponowny przebieg zachowuje kursor Etapu 06. |
| `account.security` | Zmiana danych bezpieczeństwa. Dotychczasowy e-mail bezpieczeństwa pozostaje w ścieżce kont, gdy zdarzenie już ma własną wiadomość. |
| `portal.announcement`, `portal.security` | Potwierdzony komunikat, w tym techniczny, planowana przerwa lub komunikat bezpieczeństwa. |

Przyszłe identyfikatory kontraktów obejmują nową opinię, nowe zlecenie, zapytanie ofertowe, sukces i błąd płatności, udostępnienie faktury, wygaśnięcie abonamentu, koniec promowania oraz zatwierdzenie i koniec kampanii reklamowej. Każdy przyszły moduł określi własne reguły odbiorców i stabilny identyfikator źródłowy przed rejestracją typu w `NotificationType`. Kontrakty dotyczą danych zdarzenia i wyboru kanału, bez aktywnej emisji z przyszłych modułów.

| Planowany typ | Odbiorca i referencja do kontraktu |
| --- | --- |
| `review.created` | Właściciel ocenianego profilu. Odtwarzalny identyfikator opinii. |
| `order.created`, `quote.requested` | Uczestnik przyszłego zlecenia albo uprawniony adresat zapytania. Referencja do zlecenia lub zapytania. |
| `payment.succeeded`, `payment.failed`, `invoice.available` | Właściciel rozliczenia. Identyfikator znormalizowanego zdarzenia płatności albo faktury. |
| `subscription.expired`, `promotion.ended` | Konto będące właścicielem abonamentu albo promowania. Identyfikator zakończenia konkretnego okresu. |
| `campaign.approved`, `campaign.ended` | Uprawnione konto reklamodawcy. Identyfikator decyzji albo zakończenia kampanii. |

System emituje wpis dopiero po zweryfikowaniu odbiorcy i zapisaniu źródła. Klucz deduplikacji powinien wynikać z tego samego zdarzenia po ponowieniu. W e-mailu i publicznym linku nie należy umieszczać sekretów ani pełnych danych płatności. Każdy typ wymaga mapowania preferencji, tłumaczenia i testu przejścia przez normalną trasę.
