# Centrum pomocy

Formularz `/pomoc` jest dostępny z nagłówka i stopki. Zalogowany użytkownik z potwierdzonym adresem widzi swoje sprawy i może wskazać identyfikator własnej oferty, zlecenia, firmy, zamówienia, dokumentu lub kampanii. W formularzu gościa wystarczy adres e-mail. Numer ma postać `P-<ULID>`.

Gość otrzymuje przez SMTP link ważny godzinę, z kodem w fragmencie URL. Potwierdzenie przez POST zużywa kod i tworzy dwugodzinną sesję ograniczoną do jednej sprawy. Kod można także wkleić z wiadomości. Utrata sesji wymaga zamówienia nowego linku z użyciem tego samego adresu. Odpowiedź formularza ponowienia jest jednakowa dla istniejącej i nieistniejącej sprawy. Dla kont wiadomości zapisują się w centrum powiadomień zgodnie z preferencjami. Powiadomienia gościa zawierają numer i link, a treść odpowiedzi pozostaje w portalu.

## Praca obsługi

Rola z `support.manage` otwiera kolejkę potwierdzonych zgłoszeń w Centrum operacyjnym lub w sekcji Komunikacja. W szczegółach ustawia status, priorytet, opiekuna i termin w czasie polskim. Nadanie opiekuna wymaga aktywnego konta z 2FA i dostępem do pomocy. Statusy obejmują nową sprawę, przydzielenie, pracę, oczekiwanie na użytkownika lub decyzję, rozwiązanie, zamknięcie i ponowne otwarcie. Decyzja o statusie wymaga świeżego potwierdzenia tożsamości i uzasadnienia. Użytkownik może zamknąć sprawę albo wznowić sprawę rozwiązaną lub zamkniętą.

Pracownik wybiera odpowiedź albo notatkę wewnętrzną. Tylko odpowiedź trafia do wątku użytkownika i uruchamia powiadomienie. Widok i pobranie załącznika sprawdzają zakres dla każdego żądania. Dane związane z podanym rekordem pozostają w module źródłowym z jego uprawnieniami.

## Limity i przechowywanie

Obowiązują CSRF, limity adresu i źródła, ukryte pole antyspamowe i walidacja. Załącznik do 4 MiB można dodać z konta lub po potwierdzeniu linku gościa. Akceptowane obrazy JPG, PNG i WebP są ponownie kodowane do WebP i trafiają do `storage/app/private/support`. Link pobrania jest prywatny, bez cache. Sprawa ma limit 200 wpisów i 20 załączników. Adres gościa jest szyfrowany, a porównanie przy ponowieniu używa HMAC. CRON usuwa niepotwierdzone sprawy po dwóch dobach, po 40 pozycji. Politykę przechowywania potwierdzonych spraw oraz obsługę wniosków o usunięcie zatwierdza właściciel danych przed uruchomieniem produkcji.

[SMTP](SMTP_CONFIGURATION.md) · [Kopie](BACKUP_AND_RECOVERY.md)
