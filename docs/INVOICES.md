# Dokumenty sprzedaży

Rejestr przygotowuje potwierdzenie zamówienia, potwierdzenie przyjętej wpłaty oraz pro formę na żądanie dla otwartego zamówienia. Te trzy dokumenty mają serie informacyjne. Faktury wynikają z zatwierdzonej konfiguracji rodzaju nabywcy. Potwierdzony zwrot koryguje istniejącą fakturę osobnym dokumentem i odnosi się do oryginału.

PDF jest generowany w PHP przez Dompdf z logo, fontem DejaVu Sans, polską diakrytyką, zapisanymi stronami, datami, pozycjami i podatkiem. Wydruk oparty na KSeF zawiera rzeczywisty numer i kod weryfikacji dopiero po przyjęciu. XML krajowego profilu jest walidowany przez FA(3). Pro forma ani potwierdzenia nie mają ścieżki wysyłki do KSeF. Prefiks dokumentów próbnych i oznaczenie w PDF rozdzielają obieg testowy.

Zakres krajowy obejmuje PLN i udostępnione stawki. Dokumentacja zgód, fiskalizacja B2C oraz dobór korekty do uzasadnienia i momentu rozliczenia wymagają ustalenia przed aktywacją. Panel generuje korekty kwotowe na podstawie potwierdzonych zwrotów. Inne rodzaje korekt podatkowych pozostają poza tym zakresem.

[Numeracja](INVOICE_NUMBERING.md) · [KSeF](KSEF_20.md)
