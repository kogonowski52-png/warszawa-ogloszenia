# Prywatne załączniki do wiadomości

Obsługiwane wejścia to JPEG, PNG i WebP. Kontrola Fileinfo i rzeczywistego dekodowania obrazu, wymiary, budżet pikseli i rezerwa pamięci stanowią ograniczenia niezależne od rozmiaru przesłanego pliku. PHP GD odczytuje obraz i koduje od nowa dwa warianty WebP z poprawną orientacją, do 240 i 1280 px. Oryginał oraz zbędne metadane nie są zapisywane. Dokumenty PDF pozostają poza obsługiwanymi formatami, ponieważ wymagałyby osobnego odizolowanego mechanizmu analizy i pobierania.

Domyślnie plik wejściowy ma najwyżej 1536 KiB, wiadomość mieści 4 zdjęcia, a na konto przypada 64 MiB zakodowanych wariantów. Panel pozwala zmieniać ustawienia odpowiednio w zakresie 128–4096 KiB, 1–8 zdjęć i 4–512 MiB. Rzeczywista dostępność zależy od limitów serwera WWW, PHP i osobnego budżetu dysku. Wgrywanie nie zakłada niczego o nazwie pliku klienta. Klucze ścieżek tworzy serwer z losowej wartości.

W trakcie edycji załącznik jest widoczny wyłącznie dla autora. Przeglądarka pokazuje postęp, błąd i możliwość ponowienia lub usunięcia. Klucz przesyłania chroni przed powieleniem zdjęcia po utracie odpowiedzi. Wysłanie wiąże załączniki z wiadomością w tej samej transakcji. Po 24 godzinach niewysłane pliki usuwane są przez CRON. Skan ograniczonej części prywatnego magazynu sprząta osierocone warianty.

Podgląd i pobieranie używają tras aplikacji pod `/ogloszenia/`. Serwer sprawdza sesję i udział w konkretnym wątku, a dla oczekującego pliku także autorstwo. Ścieżki fizyczne są w `storage/app/private/message-images` poza katalogiem WWW i uwzględnia je prywatna kopia zapasowa. Nagłówki odpowiedzi zabraniają współdzielonego cache i zgadywania typu MIME. [Bezpieczeństwo](MESSAGING_SECURITY.md) · [Wdrożenie](DEPLOYMENT.md)
