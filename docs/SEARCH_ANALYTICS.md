# Analityka wyszukiwarki

Raport pokazuje zagregowane frazy, kategorie, lokalizacje, użyte grupy filtrów, wyniki puste, kliknięcia wyników, użycie podpowiedzi, średni czas żądania i licznik zapisanych wyszukiwań. Dostęp wymaga `search.reports`. Zakresy miesiąca, tygodnia i 90 dni korzystają z dziennych rekordów.

Aplikacja odrzuca rozpoznane roboty i krótkookresowe powtórzenia z tej samej sesji. Zdarzenia nie przechowują adresów IP ani identyfikatorów kont. Filtr fraz usuwa adresy, cyfry i dane kontaktowe. Tabela pokazuje frazy po progu pięciu wyszukiwań, a CRON czyści agregaty po 90 dniach. Benchmark i pakiet testowy mają rejestrowanie wyłączone. Produkcja może wyłączyć analitykę przez `PORTAL_SEARCH_METRICS=false`. [Bezpieczeństwo](SECURITY.md)
