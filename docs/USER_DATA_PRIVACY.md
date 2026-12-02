# Prywatność danych kont

Publiczny profil jest opcją właściciela aktywnego konta z potwierdzonym e-mailem. Zawiera nazwę, rodzaj konta, awatar, datę dołączenia, opis, publiczne ogłoszenia i opcjonalnie preferowaną lokalizację. Dane kontaktowe użytkownika i firmy są przechowywane oddzielnie. Pochodzenie NIP jest weryfikowane składniowo i sumą kontrolną. Status weryfikacji firmy ma osobny proces.

Po potwierdzeniu tożsamości użytkownik pobiera JSON własnych danych konta, kontaktu, preferencji, firmy, zgód i ofert. Dane bezpieczeństwa potrzebne administratorowi, sekret 2FA, tokeny i dane innych osób pozostają prywatne. Zgody zawierają rodzaj decyzji, wersję dokumentu i czas. Wycofanie zgody dopisuje nową decyzję.

Zamknięcie zwykłego konta wymaga reautoryzacji i świadomego potwierdzenia. W transakcji zapisuje wniosek i anonimizację, ukrywa ogłoszenia, usuwa dane profilu, dane firmy, metody logowania i sesje, a konto przechodzi w stan zamknięty. Pozostaje techniczny identyfikator do zachowania integralności zgód i rejestrów. Dane rozliczeniowe przyszłych modułów muszą mieć własną retencję opartą na obowiązkach prawnych. Żądanie zamknięcia nie uruchamia ich automatycznego kasowania.

CRON partiami czyści wygasłe sesje i kody oraz zdarzenia bezpieczeństwa po skonfigurowanym okresie, początkowo 180 dni. Właściciel uzgadnia terminy przechowywania podstaw prawnych, dokumentów, danych księgowych i kopii. Dokumenty prawne wymagają weryfikacji przed włączeniem rejestracji. [Bezpieczeństwo](SECURITY.md)
