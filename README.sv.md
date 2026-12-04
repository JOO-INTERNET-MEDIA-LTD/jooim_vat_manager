# Kontroll av momsregistreringsnummer

Verifiera momsnummer genom VIES och beräkna om moms för kvalificerade gränsöverskridande företagsköp.

JOObox VAT Manager är en modul för PrestaShop 8.x och 9.x. Den kontrollerar momsregistreringsnummer genom VIES och kan räkna om summan för kvalificerade gränsöverskridande affärsorder. I multishop har varje butik sina egna säljarprofiler och inställningar. Modulen kräver 64-bitars PHP 8.1 eller senare. Använd en PHP-version som stöds av din PrestaShop-version.

## Installera PrestaShop-modulen

Ladda ner installations-zip och dess SHA-256-kontrollsumma från GitHub-releasetillgångarna. Verifiera kontrollsumman och ladda upp installationen ZIP genom Module Manager. De automatiska GitHub-källarkiven är för utvecklare.

## Konfigurera VIES och moms för EU-företagsorder

1. **Inställningar · Avsändningslager**. I multishop väljer du först butiken. Öppna Inställningar, lägg till en säljarprofil och ange det registrerade företagsnamnet. Lägg till ett lager i Utskickslager. Ange landet eller regionen och postnumret för det lagret.
2. **Spara och kontrollera momsregistreringsnumret**. Använd säljarens momsregistreringsnummer som utfärdats för lagerområdet. Om lagret använder en separat registrering anger du dess nummer i lagersektionen. Använd Spara och verifiera momsnummer. När profilen är klar blir den valbar i beställningsformulärets inställningar. Förnya VIES-verifieringen var 30:e dag.
3. **Beställningar för företag i EU**. Aktivera funktionen för butiken, välj säljarprofilen och den aktiva leveransbäraren, välj minst en kompatibel betalningsmetod och spara. Denna beställningsprocess använder vanliga fysiska varor, ett paket och standardbeställningsformuläret för PrestaShop i flera steg.

## Kör en testorder och granska den i Back Office

I en testbutik anger du köparföretaget och dess VIES-bekräftade momsnummer i faktureringsadressen. Välj leverans till köparens momsområde utanför lagrets momsområde och bekräfta den konfigurerade transportören. I betalningssteget, jämför den omräknade summan med beställningen och fakturan.

**moms granskning.** Orderlistan visar en kolumn för momsgranskning för beställningar där modulen tillämpade undantaget. Öppna beställningen för att verifiera företagsuppgifterna, både momsnummer och leverans. Markera recensionen som klar när du har kontrollerat informationen. Betalning och fullgörande behåller sin egen status.

## Momsvägar som stöds

Modulen täcker kvalificerade företagssändningar från ett EU-moms-territorium som stöds till ett annat. Det täcker också stödberättigade varurörelser mellan EU och Nordirland med XI momsnummer. En säljare baserad i Storbritannien, Kanada eller Norge kan använda detta arbetsflöde vid leverans från ett kvalificerat lager med en verifierad momsregistrering för det området. Inrikes beställningar och direktförsändelser från Storbritannien (England, Skottland och Wales), Kanada eller Norge följer de skatter som konfigurerats i PrestaShop. Importmoms och tullförfaranden kräver en separat inställning.

## Dokumentation och nedladdningar

- [Engelsk teknisk dokumentation](README.md)
- [Skattetäckning och gränser (engelska)](TAX_COVERAGE.md)
- [GitHub släpps](https://github.com/JOO-INTERNET-MEDIA-LTD/jooim_vat_manager/releases)
- [Rapportera ett problem](https://github.com/JOO-INTERNET-MEDIA-LTD/jooim_vat_manager/issues/new/choose)
- [Joobox Module License 1.0](LICENSE)

Licensen kräver en synlig, klickbar joobox.eu-länk i skyltfönstrets sidfot.
