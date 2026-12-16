# Newsletter

Zapis bez konta wymaga osobnego oświadczenia i potwierdzenia pocztą. Linki jednorazowe umożliwiają zmianę ustawień lub rezygnację. Pusty wybór tematu i lokalizacji oznacza wszystkie. Panel pozwala przygotować wydanie, sprawdzić podgląd i wybrać grupę, termin oraz listę wykluczeń. Widoczne wyniki rozróżniają przyjęcie przez SMTP, pominięcie i niepewny wynik.

Obieg weryfikuje zgodę ponownie przed nadaniem. Krótkie partie korzystają z kolejki po poczcie transakcyjnej. Jedna para wydanie i odbiorca ma jeden trwały wpis. Wynik niepewny oznaczamy do wyjaśnienia. Transport etapu działa w kontrolowanym środowisku testowym po włączeniu prywatnej flagi PORTAL_CMS_TEST_MAIL. Podgląd i próba mają osobne operacje. [Wdrożenie](DEPLOYMENT.md)

Przegląd redakcyjny wyświetla oznaczenie portalu, a prosta wiadomość eksponuje treść wydania. Podgląd i próba wysyłki korzystają z wybranego szablonu. Próba trafia do kolejki newslettera i na konto testowe operatora.
