# Warunki aktywacji rzeczywistych płatności

Przed zmianą `FINANCE_MODE=DISABLED` wymagane są:

- Wynik diagnostyki docelowego pakietu AZ.pl, HTTPS, poprawne odseparowanie plików prywatnych i strony w katalogu głównym.
- Próba importu aktualizacji, odtwarzania i uzgodnienia danych po kopii oraz regularny CRON i SMTP z DNS.
- Umowa ze sprzedawcą płatności i zatwierdzenie stanowiska, metody płatności, poprawność podpisów webhooków i analiza scenariusza utraty odpowiedzi.
- Sukces rzeczywistych prób sandbox rejestracji, weryfikacji, zwrotu i raportu operatora.
- Zatwierdzenie danych sprzedawcy, statusu VAT, podstawy zwolnienia, ewidencji B2C, konfiguracji KSeF i scenariusza niedostępności KSeF przez właściciela oraz księgowość.
- Przegląd prawny warunków zakupu, reklamacji, odstąpienia, natychmiastowej realizacji, polityki prywatności i prezentacji promocji.
- Audyt uprawnień, 2FA, retencji, kopii, incydentów i potwierdzenie procedury rotacji kluczy.
- Osobna, jednoznaczna zgoda właściciela portalu i wdrożeniowy zapis daty, wersji paczki, konfiguracji oraz właścicieli decyzji.

Tryb LIVE wymaga stałego adresu produkcyjnego i flagi prywatnej. KSeF produkcyjny dodatkowo wymaga własnej flagi oraz danych dostępnych w prywatnej konfiguracji. W Etapie 10 aplikacja i działania CI działają bez wysyłania prawdziwych płatności lub faktur do środowisk produkcyjnych.

[Wymagania AZ.pl](HOSTING_AZ_PL.md) · [KSeF](KSEF_20.md)

## Etap 11 · monetyzacja

Ustal ważność, cenę brutto i stawkę VAT nowych SKU, zasady pakietów, moderacji, niewykonanych świadczeń i zwrotów. Wymagana akceptacja regulaminu, fakturowania, KSeF, programu poleceń i prób. Pierwsze płatności realne wykonaj według osobnej procedury po potwierdzeniu operatora. [Cykliczność wyłączona](RECURRING_PAYMENTS.md)

## Etap 12 · sprzedaż reklam

Gotowość obejmuje testy Sandbox u obu operatorów, KSeF TEST, aktualne podatki i fiskalizację, regulamin sprzedaży i reklamy, politykę moderacji, warunki zwrotów, przejrzystość podmiotu finansującego, zgody i prywatność. Sprzedaż kampanii w Etapie 12 ma ścieżkę testową. [Warunki reklam](AD_PRIVACY.md) [Audyt](AUDYT_ETAPU_12.md)
