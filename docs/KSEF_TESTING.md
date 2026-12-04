# Próby KSeF

Próby automatyczne obejmują lokalny schemat FA(3) oraz kontrolowany przebieg challenge, szyfrowania, sesji, odpowiedzi statusowej i UPO. Odpowiedzi testu kontraktowego zawierają dane syntetyczne. Repozytorium i paczka instalacyjna mają produkcję wyłączoną.

Próbę w rzeczywistym środowisku KSeF TEST należy przeprowadzić z odrębnymi syntetycznymi danymi podmiotu i autoryzowanym dostępem testowym, po sprawdzeniu dostępności połączeń z AZ.pl:

1. Ustaw tryb SANDBOX, dane prywatne i profil do krajowego KSeF TEST na HTTPS.
2. Przygotuj zakup B2B. W kolejce zaobserwuj weryfikację, utworzenie sesji i przyjęcie faktury. Sprawdź numer, zgodność kwot w XML i UPO.
3. Zleć testowy zwrot, pobierz korektę i sprawdź odniesienie do rzeczywistego numeru testowej faktury.
4. Odłącz sieć podczas testowej wysyłki. Potwierdź przejście do ustalenia wyniku po skrócie i zachowanie tej samej faktury.
5. Zapisz datę, rodzaj testu, maskowane identyfikatory i wynik, usuń z testu zbędne dane uwierzytelniające.

Stan Etapu 10 nie obejmuje autoryzowanego wysłania dokumentu do działającego KSeF TEST. Odmowa proxy i brak dedykowanych danych testowych blokują tę próbę w bieżącym środowisku.

[Środowiska MF](https://github.com/CIRFMF/ksef-docs/blob/main/srodowiska.md) · [Warunki aktywacji](PRODUCTION_PAYMENT_CHECKLIST.md)
