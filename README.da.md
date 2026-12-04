# Verifikation af momsnummer

Bekræft momsnumre gennem VIES, og genberegn moms for kvalificerede grænseoverskridende virksomhedskøb.

JOObox VAT Manager er et modul til PrestaShop 8.x og 9.x. Den kontrollerer momsidentifikationsnumre gennem VIES og kan genberegne totalen for kvalificerede grænseoverskridende forretningsordrer. I multishop har hver butik sine egne sælgerprofiler og indstillinger. Modulet kræver 64-bit PHP 8.1 eller nyere. Brug en PHP-version, der understøttes af din PrestaShop-udgivelse.

## Installer PrestaShop-modulet

Download installations ZIP og dets SHA-256 kontrolsum fra GitHub-udgivelsesaktiverne. Bekræft kontrolsummen, og upload installations-zip gennem Module Manager. De automatiske GitHub-kildearkiver er for udviklere.

## Konfigurer VIES og moms for EU-virksomhedsordrer

1. **Indstillinger · Afsendelseslagre**. I multishop skal du først vælge butikken. Åbn Indstillinger, tilføj en sælgerprofil og indtast det registrerede virksomhedsnavn. Tilføj ét varehus i Forsendelseslagre. Indtast land eller region og postnummer for det pågældende lager.
2. **Gem og kontrollér momsnummer**. Brug sælgers momsregistreringsnummer, der er udstedt for lagerområdet. Hvis lageret bruger en separat registrering, skal du indtaste dets nummer i lagersektionen. Brug Gem og bekræft momsnummer. Når profilen er klar, bliver den valgbar i bestillingsformularens indstillinger. Forny VIES-bekræftelse hver 30. dag.
3. **Bestilling for virksomheder i EU**. Aktiver funktionen for butikken, vælg sælgerprofilen og den aktive leveringsudbyder, vælg mindst én kompatibel betalingsmetode og gem. Denne ordreproces bruger almindelige fysiske varer, én pakke og standard multi-step PrestaShop ordreformular.

## Kør en testordre og gennemgå den i Back Office

I en testbutik skal du indtaste køberfirmaet og dets VIES-bekræftede momsnummer i faktureringsadressen. Vælg levering til købers momsområde uden for lagerets momsområde, og bekræft den konfigurerede transportør. På betalingstrinnet skal du sammenligne den genberegnet total med ordren og fakturaen.

**moms gennemgang.** Ordrelisten viser en kolonne for momsgennemgang for ordrer, hvor modulet har anvendt fritagelsen. Åbn ordren for at bekræfte virksomhedsoplysningerne, både momsnumre og levering. Marker anmeldelsen som afsluttet, når du har tjekket oplysningerne. Betaling og opfyldelse beholder deres egen status.

## Understøttede momsruter

Modulet dækker kvalificerede forretningsforsendelser fra et understøttet EU-moms-område til et andet. Den dækker også berettigede varebevægelser mellem EU og Nordirland ved hjælp af XI-momsnumre. En sælger, der er baseret i Storbritannien, Canada eller Norge, kan bruge denne arbejdsgang, når den sender fra et kvalificeret lager med en bekræftet momsregistrering for det pågældende område. Indenlandske ordrer og direkte forsendelser fra Storbritannien (England, Skotland og Wales), Canada eller Norge følger de afgifter, der er konfigureret i PrestaShop. Importmoms og toldprocedurer kræver en separat opsætning.

## Dokumentation og downloads

- [Engelsk teknisk dokumentation](README.md)
- [Skattedækning og grænser (engelsk)](TAX_COVERAGE.md)
- [GitHub udgivelser](https://github.com/JOO-INTERNET-MEDIA-LTD/jooim_vat_manager/releases)
- [Rapporter et problem](https://github.com/JOO-INTERNET-MEDIA-LTD/jooim_vat_manager/issues/new/choose)
- [Joobox Module License 1.0](LICENSE)

Licensen kræver et synligt, klikbart joobox.eu-link i butiksfacadefoden.
