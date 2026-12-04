# Architektura reklamy bezpośredniej

Reklamodawca i podmiot finansujący tworzą jawny snapshot dla moderacji. Kampania określa zakres, harmonogram i model. Wersje kreacji obejmują obraz, tekst, format i cel HTTPS. Rezerwacja przechowuje przedział i powiązanie z zamówieniem, a pozycja zamówienia przechowuje cenę, podatek i parametry świadczenia. Potwierdzenie płatności i aktualizacja rezerwacji są w jednej transakcji. Kwalifikacja emisji odbywa się w żądaniu WWW.

~~~mermaid
erDiagram
    USERS ||--o{ AD_ADVERTISERS : wlasciciel
    AD_ADVERTISERS ||--o{ AD_CAMPAIGNS : zarzadza
    AD_ADVERTISERS ||--o{ AD_CREATIVES : przechowuje
    AD_CAMPAIGNS ||--o{ AD_CAMPAIGN_CREATIVES : wybiera
    AD_CREATIVES ||--o{ AD_CAMPAIGN_CREATIVES : udostepnia
    AD_CAMPAIGNS ||--o{ AD_CAMPAIGN_SLOTS : obejmuje
    AD_PLACEMENTS ||--o{ AD_CAMPAIGN_SLOTS : okresla_miejsce
    AD_CAMPAIGNS ||--o{ AD_BOOKINGS : rezerwuje
    AD_PLACEMENTS ||--o{ AD_BOOKING_SLOTS : chroni_pojemnosc
    AD_BOOKINGS ||--o{ AD_BOOKING_SLOTS : obejmuje
    FINANCE_ORDERS o|--o| AD_BOOKINGS : oplaca
    AD_CAMPAIGNS ||--o{ AD_EVENTS : rejestruje
    AD_EVENTS }o--o{ AD_DAILY : agregacja
~~~

Repozytorium i paczka mają osobne katalogi publiczne i prywatne. Apache obsługuje podkatalog bez dodatkowego vhosta produkcyjnego. MySQL koordynuje rezerwacje i limity. PHP i GD obsługują materiały. Vite i Composer działają w GitHub Actions. Dzierżawa CRON ogranicza nakładanie procesów PHP CLI. [Hosting](HOSTING_AZ_PL.md) [Szczegóły danych](DATABASE.md)
