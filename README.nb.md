# Kontroll av MVA-nummer

Bekreft MVA-nummer gjennom VIES og beregn MVA på nytt for kvalifiserte grenseoverskridende forretningskjøp.

JOObox VAT Manager er en modul for PrestaShop 8.x og 9.x. Den sjekker MVA-identifikasjonsnumre gjennom VIES og kan beregne totalen på nytt for kvalifiserte grenseoverskridende forretningsordrer. I multishop har hver butikk sine egne selgerprofiler og innstillinger. Modulen krever 64-bit PHP 8.1 eller nyere. Bruk en PHP-versjon som støttes av din PrestaShop-utgivelse.

## Installer PrestaShop-modulen

Last ned installasjonen ZIP og dens SHA-256-sjekksum fra GitHub-utgivelseselementene. Bekreft sjekksummen og last opp installasjons-zip gjennom Module Manager. De automatiske GitHub-kildearkivene er for utviklere.

## Konfigurer VIES og MVA for EU-bedriftsordrer

1. **Innstillinger · Forsendelseslagre**. I multishop velger du først butikken. Åpne Innstillinger, legg til en selgerprofil og skriv inn det registrerte firmanavnet. I Forsendelseslager legger du til ett lager. Skriv inn landet eller regionen og postnummeret til det lageret.
2. **Lagre og kontroller mva-nummeret**. Bruk selgerens MVA-identifikasjonsnummer som er utstedt for lagerområdet. Hvis lageret bruker en egen registrering, skriv inn nummeret i lagerdelen. Bruk Lagre og bekreft MVA-nummer. Når profilen er klar, blir den valgbar i bestillingsskjemainnstillingene. Forny VIES-verifisering hver 30. dag.
3. **Bestillinger for bedrifter i EU**. Aktiver funksjonen for butikken, velg selgerprofilen og den aktive leveringsleverandøren, velg minst én kompatibel betalingsmåte og lagre. Denne bestillingsprosessen bruker vanlige fysiske varer, én pakke og standard flertrinns PrestaShop-bestillingsskjema.

## Kjør en testordre og se gjennom den i Back Office

I en testbutikk skriver du inn kjøperselskapet og dets VIES-bekreftede MVA-nummer i faktureringsadressen. Velg levering til kjøperens mva-område utenfor lagerets mva-territorium og bekreft den konfigurerte transportøren. På betalingstrinnet sammenligner du den omkalkulerte summen med ordren og fakturaen.

**MVA gjennomgang.** Ordrelisten viser en MVA-gjennomgangskolonne for bestillinger der modulen brukte fritaket. Åpne bestillingen for å bekrefte bedriftsdetaljene, både MVA-nummer og levering. Merk anmeldelsen som fullført når du har sjekket informasjonen. Betaling og oppfyllelse beholder sine egne statuser.

## Støttede mva-ruter

Modulen dekker kvalifiserte forretningsforsendelser fra et støttet EU-mva-territorium til et annet. Den dekker også kvalifiserte varebevegelser mellom EU og Nord-Irland ved bruk av XI MVA-nummer. En selger basert i Storbritannia, Canada eller Norge kan bruke denne arbeidsflyten når den sender fra et kvalifisert lager med en bekreftet MVA-registrering for det området. Innenlandske bestillinger og direkte forsendelser fra Storbritannia (England, Skottland og Wales), Canada eller Norge følger avgiftene som er konfigurert i PrestaShop. Importmoms og tollprosedyrer krever et eget oppsett.

## Dokumentasjon og nedlastinger

- [Engelsk teknisk dokumentasjon](README.md)
- [Skattedekning og grenser (engelsk)](TAX_COVERAGE.md)
- [GitHub utgivelser](https://github.com/JOO-INTERNET-MEDIA-LTD/jooim_vat_manager/releases)
- [Rapporter et problem](https://github.com/JOO-INTERNET-MEDIA-LTD/jooim_vat_manager/issues/new/choose)
- [Joobox Module License 1.0](LICENSE)

Lisensen krever en synlig, klikkbar joobox.eu-lenke i bunnteksten i butikkfronten.
