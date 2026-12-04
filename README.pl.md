# Weryfikacja numeru VAT

Zweryfikuj numery VAT za pomocą VIES i przelicz podatek VAT w przypadku kwalifikujących się transgranicznych zakupów biznesowych.

JOObox VAT Manager to moduł dla PrestaShop 8.x i 9.x. Sprawdza numery identyfikacyjne VAT za pośrednictwem VIES i może przeliczyć kwotę dla kwalifikujących się transgranicznych zamówień biznesowych. W multishopie każdy sklep ma swoje własne profile i ustawienia sprzedawców. Moduł wymaga 64-bitowego PHP 8.1 lub nowszego. Użyj wersji PHP obsługiwanej przez Twoją wersję PrestaShop.

## Zainstaluj moduł PrestaShop

Pobierz instalacyjny plik ZIP i jego sumę kontrolną SHA-256 z zasobów wersji GitHub. Sprawdź sumę kontrolną i prześlij instalacyjny plik ZIP poprzez Menedżera modułów. Automatyczne archiwa źródłowe GitHub są przeznaczone dla programistów.

## Skonfiguruj VIES i VAT dla zamówień biznesowych z UE

1. **Ustawienia · Magazyny wysyłkowe**. W multishopie najpierw wybierz sklep. Otwórz Ustawienia, dodaj profil sprzedawcy i wprowadź zarejestrowaną nazwę firmy. W Magazynach wysyłkowych dodaj jeden magazyn. Wprowadź kraj lub region i kod pocztowy tego magazynu.
2. **Zapisz i zweryfikuj numer VAT**. Skorzystaj z numeru identyfikacyjnego VAT sprzedawcy wydanego dla obszaru magazynu. Jeżeli magazyn korzysta z osobnej rejestracji, w rubryce „Magazyn” należy wpisać jej numer. Użyj opcji Zapisz i zweryfikuj numer VAT. Kiedy profil jest już gotowy, staje się on możliwy do wybrania w ustawieniach formularza zamówienia. Odnawiaj weryfikację VIES co 30 dni.
3. **Zamówienia dla firm z UE**. Włącz tę funkcję dla sklepu, wybierz profil sprzedawcy i aktywnego przewoźnika, wybierz przynajmniej jedną kompatybilną metodę płatności i zapisz. W tym procesie zamówienia wykorzystywane są zwykłe towary fizyczne, jedna paczka i standardowy wieloetapowy formularz zamówienia PrestaShop.

## Uruchom zamówienie testowe i przejrzyj je w Back Office

W sklepie testowym wpisz firmę kupującą i jej numer VAT potwierdzony przez VIES w adresie rozliczeniowym. Wybierz dostawę na obszar VAT kupującego poza obszarem VAT magazynu i potwierdź skonfigurowanego przewoźnika. Na etapie płatności porównaj przeliczoną sumę z zamówieniem i fakturą.

**Przegląd VAT.** Lista Zamówienia zawiera kolumnę Przegląd podatku VAT dla zamówień, w przypadku których moduł zastosował zwolnienie. Otwórz zamówienie, aby zweryfikować dane firmy, zarówno numer VAT, jak i dostawę. Oznacz recenzję jako ukończoną po sprawdzeniu informacji. Płatność i realizacja zachowują swoje własne statusy.

## Obsługiwane trasy VAT

Moduł obejmuje kwalifikujące się przesyłki biznesowe z jednego obszaru objętego VAT UE na inny. Obejmuje również przepływ kwalifikujących się towarów między UE a Irlandią Północną przy użyciu XI numerów VAT. Sprzedawca z siedzibą w Wielkiej Brytanii, Kanadzie lub Norwegii może skorzystać z tego przepływu pracy w przypadku wysyłki z kwalifikującego się magazynu posiadającego zweryfikowaną rejestrację VAT na tym terytorium. Zamówienia krajowe i przesyłki bezpośrednie z Wielkiej Brytanii (Anglii, Szkocji i Walii), Kanady czy Norwegii podlegają podatkom skonfigurowanym w PrestaShop. Importowy podatek VAT i procedury celne wymagają osobnej konfiguracji.

## Dokumentacja i pliki do pobrania

- [Dokumentacja techniczna w języku angielskim](README.md)
- [Zakres i limity podatkowe (angielski)](TAX_COVERAGE.md)
- [Wydania GitHuba](https://github.com/JOO-INTERNET-MEDIA-LTD/jooim_vat_manager/releases)
- [Zgłoś problem](https://github.com/JOO-INTERNET-MEDIA-LTD/jooim_vat_manager/issues/new/choose)
- [Joobox Module License 1.0](LICENSE)

Licencja wymaga widocznego, klikalnego linku joobox.eu w stopce witryny sklepu.
