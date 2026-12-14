# Dziennik audytu

Widok administracyjny odczytuje zdarzenia centralne, konta, uprawnienia, moderację, płatności, reklamy, konfigurację i operacje masowe. Adaptery korzystają z identyfikatorów i dat tabel źródłowych. Gdy źródło ma identyfikator korelacji, widok pozwala nim powiązać zdarzenia. W operacji zbiorczej ten sam ULID wiąże podgląd, zapis ofert i raport partii.

Filtry obejmują moduł, typ operacji, typ i identyfikator rekordu, operatora, daty i korelację. Każde źródło ma limit odczytu i zakres uprawnień sprawdzany przed zapytaniem. Moderator odczytuje dopuszczoną moderację, operacje zbiorcze i wybrane zdarzenia reklamowe. Płatności wymagają odrębnych uprawnień dziedzinowych. Z księgi finansów wyświetlany jest nagłówek zdarzenia. Dane nabywcy, sekretów i prywatne treści pozostają u źródła.

Eksport CSV wymaga odrębnej zdolności oraz świeżego potwierdzenia tożsamości. Strumień obejmuje maksymalnie 10 000 wierszy i te same filtry i zakresy co ekran. Oryginalne dzienniki zachowują swoje dane, mechanizmy retencji oraz uprawnienia. [Role](ADMIN_PERMISSIONS.md)
