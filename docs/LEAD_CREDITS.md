# Przydziały i kredyty

Operator z uprawnieniem `requests.credits` i świeżym potwierdzeniem tożsamości przyznaje określoną liczbę odpowiedzi lub kontaktów z datą ważności i uzasadnieniem. Ta sama operacja identyfikowana przez UUID jest wykonywana raz. Korekta liczby jednostek wymaga uzasadnienia i zachowuje wykorzystane jednostki.

Operacje zużycia blokują zlecenie, wiersz firmy i właściwy przydział. Unikalność `lead_one_access` dotyczy zlecenia, firmy, bieżącego właściciela i celu. Transakcja zapisuje rezerwację i zużycie. Równoległe żądania pozostawiają saldo nieujemne. Ponowienie skutecznego odblokowania tego samego kontaktu nie zużywa nowej jednostki. Rezerwacja porzucona przez starszy lub przyszły proces jest zwalniana przez CRON po upływie ważności.

Uznana reklamacja może zwrócić jednostkę i wycofać to udostępnienie. Reklamacja wskazuje konkretny wpis zużycia, również gdy nowsze uprawnienie ma ten sam cel. Decyzja zawiera zapis audytowy. Przydział po terminie nie umożliwia nowej operacji. Kredyty umożliwiają dostęp do funkcji portalu.

## Zakupy i składniki zestawów

Po zatwierdzonej sprzedaży Etap 11 dostarcza kredyty odpowiedzi i kontaktów do istniejącego rejestru. Mogą pochodzić z samodzielnych produktów, zestawu albo terminu abonamentowego. Kredyty abonamentowe aktywują się wraz z okresem. Filtrowanie dotyczy firmy, władztwa i czasu. Dostęp do kontaktu nadal wymaga uprawnienia członka firmy i zgody zleceniodawcy. Pełny zwrot wyłącza niewykorzystane kredyty z cofniętych składników oraz zapisuje korektę w księdze. [Zestawy](PRODUCT_BUNDLES.md)
