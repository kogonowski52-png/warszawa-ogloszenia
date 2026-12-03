# Wybór i potwierdzenie prac

`request_awards` zachowuje identyfikator i numer zaakceptowanej wersji oraz kopię jej warunków. Transakcja blokuje zlecenie i właściwą firmę. Tylko jedno aktywne wskazanie jest przechowywane w `service_requests.active_award_id`. Firma potwierdza gotowość. Po upływie trzech dni bez potwierdzenia CRON ponownie otwiera przyjmowanie ofert.

Firma zgłasza wykonanie prac, klient potwierdza je odrębnie. Klient i wykonawca mogą zgłosić problem. Operator zapisuje obsługę sprawy, bez automatycznego orzekania o jakości prac i rozliczeniu. Przy zmianie terminu druga strona zatwierdza datę proponowaną w panelu.

Opinia Etapu 08 może użyć jednej z podstaw wynikających z rzeczywistych zdarzeń, od wiadomości lub otrzymanej oferty po potwierdzenie przez klienta. Sama deklaracja wykonawcy ma odrębną etykietę. Portal zapisuje decyzje i komunikację, a strony samodzielnie odpowiadają za uzgodnione rozliczenia i wykonanie usługi.

Oferty pozostałych firm otrzymują status niewybranych. Po ponownym otwarciu wskutek braku potwierdzenia lub rezygnacji wcześniejsze, wciąż ważne oferty wracają do stanu sprzed wyboru. Wcześniej odrzucone oferty zachowują decyzję klienta.
