# Dane rozliczeniowe i księgowość

`BillingProvider` przyjmuje ID zamówienia. Implementacja lokalna tworzy dokumenty z utrwalonych danych i nie wymaga płatnej usługi zewnętrznej. Fakturownia, inFakt i wFirma pozostają możliwymi implementacjami kontraktu w kolejnych etapach.

Nabywca z dostępem do zamówienia może pobrać dokument w panelu. Firma ma osobny odczyt i eksport własnego zakresu. Dostęp administracyjny do PDF, XML i UPO wymaga uprawnienia dokumentów oraz aktualnego potwierdzenia tożsamości. Pliki są generowane z szyfrowanego zapisu lub zwracane z prywatnej bazy po autoryzacji.

Księgowość może pobrać raporty okresowe zamówień, płatności, zwrotów, dokumentów i uzgodnień w CSV oraz faktury w PDF i XML. Dane zestawień pochodzą z rejestrów portalu i operatora. Weryfikacja wyliczeń deklaracji i obowiązków ewidencyjnych jest osobną czynnością księgową.

[Dokumenty](INVOICES.md) · [Raporty](FINANCIAL_REPORTS.md)
