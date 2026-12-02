# Płatności, zwroty i faktury

## Integracja

Adapter `PaymentGateway` odpowiada za inicjację, adres przekierowania, sprawdzenie statusu, weryfikację powiadomienia i zwrot. Przelewy24 oraz PayU implementują ten sam kontrakt domeny, z odrębnymi formatami podpisu, konfiguracją konta, statusami i procedurą zwrotu. Metody BLIK, szybkie przelewy i karty wybiera klient na obsługiwanej stronie operatora. Dane kart nie trafiają do portalu, dzienników ani bazy. Identyfikatory tokenizacji cyklicznej dopuszczalne po uzgodnieniu umowy, zgód i oceny ryzyka.

Dane sprzedawcy, klucze i adresy oddzielone dla sandbox i produkcji. Produkcyjny adapter sprawdza poprawność środowiska przed otwarciem checkout. Symulacje znajdą się wyłącznie w izolowanych testach. Adres powrotu, webhooka i dokumentów generowany z zaufanej domeny oraz prefiksu `/ogloszenia/`. W razie braku wybranego operatora checkout pokazuje rzeczywisty stan niedostępności. [Dokumentacja Przelewy24](https://developers.przelewy24.pl/) · [Dokumentacja PayU](https://developers.payu.com/europe/)

## Realizacja

1. Wiersz zamówienia i próba mają unikalne referencje oraz zamrożone pozycje, walutę, kwoty i datę ważności. Klucz idempotencji wiąże kliknięcia i ponowienia z jedną operacją dla danego kupującego.
2. Przekierowanie weryfikuje zaufaną domenę operatora, a powrót klienta jedynie pokazuje bieżący stan. Żądanie poza oczekiwanym zakresem walidacji nie zmienia zamówienia. Timeout inicjacji oznacza próbę niepewną i uzgodnienie przed ponowieniem.
3. Webhook ma ścisły limit rozmiaru, metodę POST, format dostawcy i wyjątek CSRF ograniczony do tej trasy. Weryfikacja obejmuje podpis na wymaganych danych, bezpieczne porównanie, identyfikator handlowca, referencję, walutę, kwotę i potwierdzenie po stronie API tam, gdzie wymaga go PSP. Nie ufać wersji payloadu otrzymanej z frontendu. Monitorować błędy podpisu i respektować reguły retry operatora.
4. Po wiarygodnym przyjęciu zapisać `payment_events` i zadanie ponownego przetworzenia w trwałej transakcji. Potwierdzenie odbioru używa formatu wymaganego przez PSP. Powtórzenie o tym samym kluczu i zgodnej treści otrzymuje zgodną odpowiedź. Tożsamość kwoty sama w sobie nie identyfikuje zdarzenia. Kolizja klucza z innym payloadem trafia do alarmu i uzgodnienia, bez zmiany księgi.
5. Procesor blokuje próbę i zamówienie, ocenia dozwolone przejścia i zapisuje pozycje księgi oraz outbox uprawnień. Deduplikuje po identyfikatorze zdarzenia i po operacji rozliczenia. Opóźnione zdarzenie nie nadpisuje nowszego stanu. Przy drugim opłaceniu innej próby to samo uprawnienie nie jest wydawane ponownie, nadpłata trafia do uzgodnienia i refundu.
6. Harmonogram porównuje niezamknięte próby i dzienne zestawienia PSP. Różnice pokazują kwotę, przyczynę, identyfikatory i stan ręcznej decyzji. Dane dostępowe i surowy materiał zawierający PII podlegają osobnej kontroli.

## Zwroty i fakturowanie

Zwrot całkowity lub częściowy ma własny klucz, blokadę sumy zaplanowanej i rozliczonej w relacji do skutecznej wpłaty oraz przyczynę. Operator finansowy potwierdza w panelu, przy ryzyku wymagana rozdzielona akceptacja. Po potwierdzeniu PSP księga odnotowuje operację i jej skutki produktowe zgodnie z polityką. Brak jednoznacznego wyniku wymaga odpytywania statusu i ponowienia jedynie w granicach kontraktu PSP.

Adapter `InvoiceGateway` obsługuje wystawienie, stan i korektę, z niezmiennym snapshotem danych nabywcy, idempotencją i bezpiecznym pobieraniem dokumentu. Integrację z KSeF lub dokumentami zastępczymi i wymogi fiskalne potwierdza księgowość zgodnie z obowiązującymi regułami w dacie wdrożenia. Faktury i dane podatkowe mają odrębną retencję od danych konta. [Monetyzacja](MONETIZATION.md) · [Testy](TESTING.md)

## Bramka odbioru operatora

| Scenariusz sandbox | Oczekiwany dowód |
|---|---|
| Powrót kupującego przed potwierdzeniem | Oczekiwanie lub odczyt stanu, bez naliczenia świadczenia. |
| Ponowne dostarczenie oraz równoległe próby | Jeden efekt księgowy na operację i jedno przyznanie uprawnienia. Każda rzeczywista nadpłata jest widoczna w uzgodnieniu. |
| Awaria po przyjęciu powiadomienia i przed przetworzeniem | Zdarzenie pozostaje w bazie, po wznowieniu kolejki powstaje jeden wpis księgowy i jeden efekt biznesowy. |
| Niedopasowana kwota, waluta, sprzedawca lub podpis | Brak skutku księgowego, skorelowany wynik walidacji i odpowiedź zgodna z kontraktem operatora. |
| Zwrot częściowy po zwrocie częściowym | Suma księgi i rezerwacji zwrotów nie przekracza wpłaty. Faktura korygująca jest powiązana z rozliczeniem. |

Dla każdego dostawcy zachować wersję kontraktu, konfigurację wybranych metod, reguły podpisu i odpowiedzi, terminy potwierdzeń oraz uzgodniony limit opóźnienia między trwałym przyjęciem a realizacją przez CRON. Dopiero rzeczywiste próby sandbox na środowisku testowym potwierdzą te warunki.
