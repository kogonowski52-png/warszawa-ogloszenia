# Nawigacja administracji

Panel ma niezależny układ Blade, własny arkusz stylów, zwijane grupy, breadcrumbs oraz wyszukiwarkę. `AdminNavigation::register` dodaje pozycję z nazwaną trasą, ikoną, parametrami i wymaganym uprawnieniem. Moduły mogą rozszerzać rejestr z providera. Renderowanie sprawdza istnienie trasy i uprawnienie użytkownika. Middleware oraz kontrolery domenowe egzekwują dostęp niezależnie od menu.

Wyszukiwarka kieruje do rzeczywistych ogłoszeń, użytkowników, firm, zamówień, faktur, kampanii i zgłoszeń. Każdy typ wyników wymaga uprawnienia docelowego modułu. Prywatne wyszukiwanie wykonuje POST z CSRF. Odczyt po e-mailu wymaga `users.private`, a konta administracji pozostają poza wyszukiwaniem e-mailowym dla delegowanych pracowników. Audyt zapisuje fakt odczytu. [Panel](ADMIN_PANEL.md) · [Bezpieczeństwo](ACCOUNT_SECURITY.md)
