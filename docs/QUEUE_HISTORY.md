# Historia kolejki i CRON

Ekran **System → Kolejka i CRON** pokazuje ostatnie przebiegi harmonogramu, 7-dniowe statystyki operacji i stronicowaną historię. Filtruj po stanie, rodzaju i identyfikatorze korelacji. Szczegóły obejmują poszczególne próby, rozpoczęcie, zakończenie, czas wykonania i bezpieczny opis wyniku.

Laravel zapisuje przyjęcie, wykonanie, zakończenie, błąd i ponowienie. CRON uzupełnia wpisy starszych aktywnych zadań i oznacza brak potwierdzenia po przerwaniu procesu. Zadania finansowe przechodzą przez istniejący `FinanceWork` z własną dzierżawą i kontrolą wersji. Ich projekcja wymaga także `finance.reconcile`. Nowy dziennik przechowuje identyfikator, stały kod rodzaju, czas i wynik. Istniejące zaszyfrowane zadania pocztowe pozostają w kolejce roboczej. Wysłanie SMTP z wynikiem niepewnym wymaga bezpiecznej weryfikacji, a nowy link dostępu można zamówić osobno.

Operator z `admin.queue.retry` po ponownym potwierdzeniu tożsamości może anulować niezarezerwowaną próbę kontrolną lub utworzyć jeden nowy test po udokumentowanym błędzie. Próba zapisuje unikalny klucz pięciominutowego okna. Praca finansowa pozostaje pod kontrolą istniejącej operacji dziedzinowej, a powiadomienia grupowane korzystają z roszczenia dostawy i identyfikatorów zdarzeń. Mailable kont i pomocy ma jedną próbę SMTP.

CRON działa w krótkich uruchomieniach na bazie MySQL, także przy wyłączonym PCNTL. Każde przejście stanu od razu trafia do agregatu dziennego. Szczegóły zadań zakończonych, anulowanych, nieudanych i ponowionych utrzymywane są przez 30 dni, a agregaty przez 365 dni. Sprzątanie jest ograniczone do 150 zadań i 100 dniowych wierszy w przebiegu. Wpisy przebiegów przed aktualizacją mają zakres historycznie zmierzony przez poprzednią wersję.

[Instalacja i CRON](HOSTING_DIAGNOSTICS.md) · [Audyt](ADMIN_AUDIT.md)
