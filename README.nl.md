# Btw-nummercontrole

Controleer BTW-nummers via VIES en herbereken de BTW voor in aanmerking komende grensoverschrijdende zakelijke aankopen.

JOObox VAT Manager is een module voor PrestaShop 8.x en 9.x. Het controleert btw-identificatienummers via VIES en kan het totaal herberekenen voor in aanmerking komende grensoverschrijdende zakelijke bestellingen. In multishop heeft elke winkel zijn eigen verkopersprofielen en instellingen. De module vereist 64-bit PHP 8.1 of hoger. Gebruik een PHP-versie die wordt ondersteund door uw PrestaShop-release.

## Installeer de PrestaShop-module

Download de installatie-ZIP en de SHA-256-controlesom van de GitHub-release-items. Controleer de controlesom en upload de installatie-ZIP via Module Manager. De automatische GitHub-bronarchieven zijn voor ontwikkelaars.

## Configureer VIES en BTW voor zakelijke bestellingen in de EU

1. **Instellingen · Verzendmagazijnen**. In multishop selecteert u eerst de winkel. Open Instellingen, voeg een verkopersprofiel toe en voer de geregistreerde bedrijfsnaam in. Voeg in Verzendmagazijnen één magazijn toe. Voer het land of de regio en de postcode van dat magazijn in.
2. **Btw-nummer opslaan en controleren**. Gebruik het btw-identificatienummer van de verkoper dat is uitgegeven voor het magazijngebied. Als het magazijn een aparte registratie gebruikt, vult u het nummer ervan in het magazijngedeelte in. Gebruik BTW-nummer opslaan en verifiëren. Wanneer het profiel klaar is, wordt het selecteerbaar in de bestelformulierinstellingen. Verleng de VIES-verificatie elke 30 dagen.
3. **Bestellingen voor bedrijven in de EU**. Schakel de functie voor de winkel in, selecteer het verkopersprofiel en de actieve bezorgdienst, kies ten minste één compatibele betaalmethode en sla op. Dit bestelproces maakt gebruik van gewone fysieke goederen, één pakket en het standaard meerstaps PrestaShop-bestelformulier.

## Voer een testorder uit en bekijk deze in Back Office

Voer in een testwinkel het kopersbedrijf en het door VIES bevestigde BTW-nummer in het factuuradres in. Kies voor levering in het BTW-gebied van de koper, buiten het BTW-gebied van het magazijn en bevestig de geconfigureerde vervoerder. Vergelijk bij de betaalstap het herberekende totaal met de bestelling en factuur.

**BTW herziening.** De lijst Bestellingen toont een kolom BTW-controle voor bestellingen waarbij de module de vrijstelling heeft toegepast. Open de bestelling om de bedrijfsgegevens, zowel BTW-nummers als levering, te verifiëren. Markeer de beoordeling als voltooid wanneer u de gegevens heeft gecontroleerd. Betaling en uitvoering behouden hun eigen status.

## Ondersteunde BTW-routes

De module omvat in aanmerking komende zakelijke zendingen van het ene ondersteunde btw-gebied in de EU naar het andere. Het omvat ook de in aanmerking komende goederenbewegingen tussen de EU en Noord-Ierland met behulp van XI BTW-nummers. Een verkoper gevestigd in Groot-Brittannië, Canada of Noorwegen kan deze workflow gebruiken bij verzending vanuit een in aanmerking komend magazijn met een geverifieerde btw-registratie voor dat gebied. Binnenlandse bestellingen en directe verzendingen vanuit Groot-Brittannië (Engeland, Schotland en Wales), Canada of Noorwegen volgen de belastingen die zijn geconfigureerd in PrestaShop. Import-btw- en douaneprocedures vereisen een aparte opzet.

## Documentatie en downloads

- [Engelse technische documentatie](README.md)
- [Belastingdekking en limieten (Engels)](TAX_COVERAGE.md)
- [GitHub-releases](https://github.com/JOO-INTERNET-MEDIA-LTD/jooim_vat_manager/releases)
- [Meld een probleem](https://github.com/JOO-INTERNET-MEDIA-LTD/jooim_vat_manager/issues/new/choose)
- [Joobox Module License 1.0](LICENSE)

De licentie vereist een zichtbare, klikbare joobox.eu-link in de voettekst van de winkel.
