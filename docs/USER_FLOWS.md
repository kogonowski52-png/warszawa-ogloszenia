# Przepływy użytkowników

## Gość i kupujący

1. Wybiera frazę, obszar i ewentualnie kategorię. Widok wyników utrzymuje zaznaczenia w URL. Filtry mobilne pokazują liczbę aktywnych warunków i akcję wyczyszczenia. Wynik pusty podaje powód i pozwala zmienić warunki. Mapa ładuje się po wybraniu i ma równoważną listę.
2. Otwiera szczegóły z galerią, ceną, dostępnością, warunkami, lokalizacją, sprzedającym i zgłoszeniem. Ofertę wygasłą lub wycofaną obsługuje odpowiedni status i linki do kategorii. Użytkownik może obserwować, porównać kompatybilne oferty lub zapisać wyszukiwanie i osobno ustawić alerty.
3. Kontakt wymaga uwierzytelnienia i odpowiednich weryfikacji. Po logowaniu wraca do zaplanowanej akcji przez zatwierdzony lokalny adres. Wysyłka tworzy wątek raz dla powtórzonego klucza. Blokada w dowolnym kierunku odcina nowe wiadomości, istniejące rozmowy podlegają zasadom retencji i bezpieczeństwa.
4. Gość także może zgłosić treść wymagającą reakcji. Formularz ma uzasadnienie, dowód, możliwość wskazania konkretnego URL i komunikat odbioru. Uprawnione strony otrzymują uzasadnienie decyzji oraz trasę odwołania. [Zakres prawny](SECURITY.md)

## Użytkownik i ogłoszeniodawca

1. Rejestracja e-mail lub Google, przyjęcie warunków i oddzielna zgoda marketingowa. Po weryfikacji adresu konto prywatne lub tworzenie profilu firmy. Włączanie 2FA pokazuje odzyskanie dostępu i kończy poprzednie sesje dla operacji ryzyka. Błędne logowanie chroni przed odgadywaniem konta.
2. Kreator wybiera kategorię, dobiera pytania z wersji schematu, zapisuje roboczą rewizję i status mediów. Cena, czas, płatność, limity i wymagany zakres pokazane przed zatwierdzeniem. Nieprawidłowy plik zgłasza konkretny powód. Podgląd korzysta z widoku klienta przez prywatny podpisany URL z krótkim TTL i kontrolą właściciela.
3. Wysłanie tworzy wniosek do publikacji. Płatne publikacje rezerwują uprawnienie po zweryfikowanej płatności, darmowe na podstawie aktywnej polityki. Publikacja następuje po obu spełnionych warunkach i zatwierdzeniu mediów. Odrzucenie i niewykorzystanie rozliczane wg taryfy i prawa. [Monetyzacja](MONETIZATION.md)
4. W panelu można poprawić tekst po informacji moderatora, opublikować nową rewizję, ustawić dostępność, skopiować do szkicu, odnowić, archiwizować i przejrzeć liczniki. Zakończenie ważności usuwa ze źródeł publicznych nawet przed fizycznym sprzątaniem przez CRON. Import daje raport wierszy i akceptację wykonania, eksport jest ograniczony zakresem konta.
5. Ustawienia zawierają sesje, zgody, aktywność, płatności, faktury, blokady, preferencje i żądania prywatności. Usuwanie ma wyjaśnienie i reautoryzację, eksport jest prywatny i terminowy.

## Firma i zlecenie

- Właściciel zakłada organizację, zaprasza członków, ustala role, dodaje dane i katalog usług, godziny z wyjątkami, obszar realizacji, logo, okładkę i portfolio. Składa dokumenty prywatnym kanałem, a zatwierdzona weryfikacja pojawia się na profilu. Premium wynika z aktywnego uprawnienia. Profil publikuje wyłącznie zatwierdzone zdjęcia i dane, lead jest widoczny dla właściwych osób firmy.
- Zlecający opisuje zakres, miejsce, dostępność, budżet i załączniki oraz wybiera sposób kontaktu. Po moderacji wykonawca składa ofertę, zlecający porównuje uprawnione odpowiedzi i wybiera wykonawcę transakcyjnie. Dalsza rozmowa jest prywatna. Odwołanie, zamknięcie i brak wyboru mają jawne statusy.
- Opinie po uprawnionej interakcji. Firma może odpowiedzieć, autor zgłosić nadużycie, moderator rozstrzyga i dokumentuje wynik. Agregacja ujawnia liczbę opinii i kryterium weryfikacji. Zweryfikowany przedsiębiorca i płatny profil mają odrębne oznaczenia.

## Checkout i reklamy

1. Użytkownik wybiera pozycję lub pakiet, sprawdza skutki i ważność oraz cenę finalną, ewentualnie podaje kod i dane do dokumentu. Stan zamówienia z referencją, powrotem i oczekiwaniem na potwierdzenie.
2. Przekierowanie do operatora, powrót do stanu `oczekuje`, weryfikacja zdarzenia i przyznanie uprawnienia dokładnie raz. Po wróceniu przed webhookiem interfejs odświeża status bez ponownego zlecenia płatności. Raport i faktura po rozliczeniu zgodnie z zasadami. [Płatności](PAYMENTS.md)
3. Reklamodawca rejestruje się, sprawdza format i dostępność, wybiera terminy i targetowanie, rezerwuje z TTL, wgrywa kreację, płaci i sprawdza status moderacji. Edycja aktywnej kreacji tworzy wersję. Materiał odrzucony pokazuje powód, możliwość korekty i ścieżkę zwolnienia albo rozliczenia rezerwacji.
4. Kampania startuje po decyzji i opłaceniu, pilnuje granic i limitów, kończy automatycznie. Panel pokazuje wystawione dokumenty, metryki, daty i eksport. [Reklama](ADVERTISING.md)

## Moderacja i operacje

Kolejka sortuje priorytet i czas, a moderator przydziela sprawę, widzi minimalny kontekst i podejmuje wersjonowaną decyzję z podstawą i terminem odwołania. Inna uprawniona osoba rozpatruje odwołanie. Uczestnik dostaje prywatne powiadomienie. Audyt zawiera aktora, przedmiot, działanie i korelację. Finanse, bezpieczeństwo i administrator techniczny obsługują odrębne kolejki i podwójną akceptację operacji wysokiego ryzyka. [Panel](ADMIN_PANEL.md)
