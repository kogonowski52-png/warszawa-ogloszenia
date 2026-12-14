# Podejrzane rejestracje

W panelu **Użytkownicy → Podejrzane rejestracje** oraz w Centrum operacyjnym trafiają sprawy do ręcznej oceny. Godzinne liczniki obejmują liczbę prób rejestracji, nowe konta wymagające aktywacji, powtarzanie adresu, reakcje na limity, pole antyspamowe i nieudane potwierdzenia. Sygnały z formularza pomocy wykorzystują ten sam mechanizm. Współdzielony adres sieciowy może wytworzyć sprawę zbiorczą, a sam sygnał pozostawia dostęp do kont bez zmian.

Operator z `users.registration-risk` otwiera sprawę i zapisuje uzasadnienie. Przy podwyższonym ryzyku i ustalonym, niepotwierdzonym koncie może po weryfikacji wstrzymać aktywację na maksymalnie dobę, a następnie zwolnić ją wcześniej. Decyzje używają blokady rekordu konta i sprawy, kontroli 2FA i świeżego potwierdzenia. Aktywacja sprawdza aktualny termin blokady przed zużyciem kodu. Ręczna weryfikacja pozostaje konieczna, ponieważ nieudane próby mogą pochodzić od osoby trzeciej.

Mechanizm zapisuje liczniki i pseudonimy HMAC z kluczem instalacji. Sprawy zawierają rodzaj sygnału, liczbę prób, ryzyko, stan i opcjonalne powiązanie z konkretnym kontem. CRON usuwa liczniki i klucze grup po 24 godzinach i szczegóły spraw po 90 dniach w ograniczonych partiach. Uzasadnienie administracyjne pozostaje w audycie z identyfikatorem sprawy.

[Architektura przyszłych formularzy](GUEST_PUBLICATION_ARCHITECTURE.md)
