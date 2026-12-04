# Raporty reklamodawcy i administracji

Panel i CSV pokazują przedział dat, wymiary emisji, załadowania, widoczność, zaakceptowane kliknięcia, korekty i kwalifikowane jednostki. CTR to zaakceptowane kliknięcia podzielone przez wyświetlenia po korektach. eCPM i eCPC wykorzystują koszt CPM w rejestrze, odpowiednio na tysiąc wyświetleń i jedno kliknięcie. Niewyliczalne metryki mają pustą wartość.

Widok stosuje stronicowanie, zakres do 366 dni i limit CSV 25 000 wierszy z podanymi wymiarami. Administrator widzi dane przekrojowe za odpowiednim uprawnieniem. Raport kampanii sprawdza reklamodawcę i członkostwo firmy. Liczniki rozliczeniowe w kampanii są natychmiastowe, a raport wymaga przebiegu CRON. [Prywatność](AD_PRIVACY.md)

Panel sprzedaży grupuje zakontraktowane kwoty według reklamodawcy, kategorii i powierzchni. Zamówienia obejmujące kilka miejsc tworzą osobną grupę bez przypisywania pełnej wartości każdej powierzchni. Zapłata brutto, wartość netto, VAT i zatwierdzone zwroty są osobnymi wartościami. Widok wymaga równocześnie uprawnienia raportów reklamowych i wglądu w zamówienia finansowe. Przychód rozpoznany i zysk wymagają odrębnych zasad księgowych.
