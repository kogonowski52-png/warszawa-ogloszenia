# Nieważny ruch i korekty

Obrona obejmuje szyfrowany autentyczny bilet, 10 minut ważności, związanie z urządzeniem i dziennym skrótem sesji, limity żądań, odrzucenie rozpoznanych robotów i prefetch, wymóg załadowania oraz unikalność pary biletu i typu. Limity na kampanię i sesję wynoszą 24 załadowania, 8 kwalifikowanych wyświetleń i 5 kliknięć dziennie.

Administracja pokazuje powody odrzuceń i liczby bieżącego dnia. Korekta widocznego zdarzenia tworzy osobny wpis, koryguje limit i przechodzi przez agregację. Podejrzane zdarzenia są heurystyką. Włączenie płatności za kliknięcia wymaga odrębnej weryfikacji jakości ruchu. [Wskaźniki raportu](AD_ANALYTICS.md)
