# Architektura przyszłych publikacji gości

W Etapie 14 FIX publicznym obiegiem gościa jest centrum pomocy. Uwierzytelnienie linkiem, ograniczona sesja i liczniki antyspamowe mają tu własny zakres. Publikacja oferty bez konta wymaga osobnego modelu właściciela i odbioru.

| Moduł | Obecna zależność | Projekt przyszłej migracji |
|---|---|---|
| Ogłoszenia | `listings.owner_id`, blokada `users` oraz granty, rewizje, limity i ulubione | Wprowadzić jawny podmiot publikacji z dwoma typami. Przenieść istniejących właścicieli po stabilnych kluczach. Łączyć publikację z dokładnie jednym podmiotem. |
| Zlecenia | Obecny gość może mieć szkic o `guest_digest`. Publiczne zlecenie, wybór i wydanie kontaktu wymagają właściciela z kontem. | Przenieść wyłącznie potwierdzone szkice do podmiotu gościa. Sprawdzić polityki wyboru, odpowiedzi przedsiębiorcy, kontaktu, cofania, delegacji i zmian publicznej wersji. |
| Płatności | Zamówienie używa `finance_orders.user_id`, a realizacja utrwala identyfikator właściciela i zakres usługi. | Zakup gościa powinien wiązać wskazaną ofertę i podmiot, a zgoda na koszt, potwierdzenie płatności i idempotencja muszą zachować dzisiejsze granice. |
| Uprawnienia | Publikacja, kredyty, pakiety i firma mają zakres konta lub uprawnionej firmy. | Dodać uprawnienie ograniczone do jednej oferty i operacji. Połączenie późniejszego konta wymaga udowodnienia obu stron i transakcji z audytem. |
| Powiadomienia | Powiadomienia w aplikacji należą do `user_id`; SMTP i dostawy mają idempotentne klucze. | Poczta gościa powinna prowadzić do sesji z zakresem. Poczta transportowa wymaga odrębnego celu i retencji, a prywatne odpowiedzi pozostają w portalu. |
| Moderacja | Polityki stanu, blokady właściciela, odwołania, koszt i kwalifikacja reklam są egzekwowane na pojedynczej ofercie. | Zachować metrykę wersji, zasady moderacji oraz niezależną kwalifikację Google. Sesja gościa dowodzi uprawnienia wyłącznie do wskazanego zasobu. |
| Limity | Liczniki publikacyjne i mediów serializuje blokada właściciela. | Zastąpić właściciela wspólną blokadą podmiotu. Wspierać limity per potwierdzony adres i operację przy zminimalizowanych sygnałach. |
| Dokumenty sprzedaży | Zamówienie i księga zawierają migawki faktur oraz szyfrowane dane nabywcy. | Zachować migawki, numerację i odrębny zakres pobrań. Zmiana typu podmiotu po założeniu konta pozostawia historycznego nabywcę w dokumencie. |

Nowe linki mogą użyć oddzielnej tabeli sekretów, tokenów z krótkim TTL, hasha, przeznaczenia i limitu operacji. Przeniesienie do konta wymaga blokad w jednej transakcji oraz unieważnienia poprzednich linków. Wspólne sygnały antyspamowe można zaadaptować przez jawnie nazwane cele i progi. Pomiary mają uwzględniać współdzielone adresy, pomyłki użytkowników i bezpieczne odwołanie.

[Centrum pomocy](SUPPORT_TICKETS.md) · [Sygnały](SUSPICIOUS_REGISTRATIONS.md)
