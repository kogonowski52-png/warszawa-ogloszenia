# Agregaty finansowe i kontrola zgodności

Agregat dzienny opiera się na czasie Europe/Warsaw dla zdarzeń utrwalonych w UTC. Tryby LIVE, SANDBOX i AUTOMATED_TEST mają oddzielne stany przeliczenia. Metryki obejmują zamówienia, potwierdzone wpłaty, zwroty i rozliczenia operatora. Płatna pozycja ma grupowanie SKU i stawki VAT. Miesiąc składa się z sum dni. Raporty grupują też sprzedaż pakietów, abonamentów i promocji.

Zapis zdarzenia finansowego atomowo zmienia identyfikator wersji doby do ponownego przeliczenia. CRON oblicza dobę z księgi, ponownie sprawdza wersję i zastępuje wartości jedną transakcją. Powtórzenie nie powiela kwot. Import rozrachunków oznacza właściwe dni operatora. Opóźniona lub niepełna projekcja uruchamia dokładny odczyt księgi. Raport pokazuje wtedy źródło bez znacznika aktualności agregatu.

Administrator zleca odbudowę i weryfikuje dzień z rejestrem przez panel. CRON uzupełnia pulę małymi partiami. Odczyt rejestru jest kosztowniejszy podczas odbudowy lub dla niestandardowego zakresu. Faktury i korekty korzystają ze swoich oryginalnych, utrwalonych zapisów. [Benchmark](MONETIZATION_BENCHMARK.md)
