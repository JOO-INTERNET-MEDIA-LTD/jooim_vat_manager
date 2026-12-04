# Iwwerpréiwung vun der TVA-Nummer

Verifizéiere TVA Zuelen duerch VIES a reberechent TVA fir berechtegt grenziwwerschreidend Geschäftskaaf.

JOObox VAT Manager ass e Modul fir PrestaShop 8.x an 9.x. Et kontrolléiert TVA Identifikatiounsnummeren duerch VIES a kann den Total fir berechtegt grenziwwerschreidend Geschäftsbestellungen nei berechnen. Am Multishop huet all Buttek seng eege Verkeeferprofiler an Astellungen. De Modul erfuerdert 64-Bit PHP 8.1 oder méi spéit. Benotzt eng PHP Versioun ënnerstëtzt vun Ärer PrestaShop Verëffentlechung.

## Installéiert de PrestaShop Modul

Luet d'Installatioun ZIP a seng SHA-256 Checksum vun de GitHub Verëffentlechungsaktivitéiten erof. Vergewëssert Iech de Checksum an lued d'Installatioun ZIP duerch Modul Manager erop. Déi automatesch GitHub Quellarchive si fir Entwéckler.

## VIES an TVA konfiguréieren fir EU Geschäftsbestellungen

1. **Astellungen · Versandlageren**. Am Multishop, wielt éischt de Buttek. Öffnen Astellungen, füügt e Verkeeferprofil a gitt den registréierte Geschäftsnumm. An Dispatch Warehousen, füügt ee Lager un. Gitt d'Land oder d'Regioun an d'Postcode vun deem Lager un.
2. **TVA-Nummer späicheren an iwwerpréiwen**. Benotzt d'Verkeefer TVA Identifikatiounsnummer fir de Lagergebitt ausgestallt. Wann de Lager eng separat Aschreiwung benotzt, gitt seng Nummer an der Lagersektioun. Benotzt Späicheren a verifizéiert TVA Nummer. Wann de Profil fäerdeg ass, gëtt et an den Astellunge vum Bestellformular auswielbar. Erneit d'VIES Verifizéierung all 30 Deeg.
3. **Bestellunge fir Entreprisen an der EU**. Aktivéiert d'Feature fir de Buttek, wielt de Verkeeferprofil an den aktive Liwwerfuerer, wielt op d'mannst eng kompatibel Bezuelmethod a späichert. Dëse Bestellungsprozess benotzt gewéinlech kierperlech Wueren, eng Pak an de Standard Multistep PrestaShop Bestellungsform.

## Fuert eng Testbestellung aus a iwwerpréift se am Back Office

An engem Testgeschäft gitt de Keeferfirma a seng VIES-bestätegt TVA Nummer an der Rechnungsadress. Wielt d'Liwwerung op d'TVA-Territoire vum Keefer ausserhalb vum Lager TVA-Territoire a bestätegt de konfiguréierten Carrier. Am Bezuelungsschrëtt, vergläicht den neiberechenten Total mat der Bestellung an der Rechnung.

**TVA Iwwerpréiwung.** D'Bestellungslëscht weist eng TVA Iwwerpréiwungskolonne fir Bestellungen wou de Modul d'Befreiung ugewannt huet. Öffnen d'Bestellung fir d'Firma Detailer z'iwwerpréiwen, souwuel TVA Zuelen a Liwwerung. Markéiert d'Iwwerpréiwung komplett wann Dir d'Informatioun iwwerpréift hutt. Bezuelung an Erfëllung halen hir eege Status.

## Ënnerstëtzt TVA routes

De Modul deckt berechtegt Geschäftssendunge vun engem ënnerstëtzten EU TVA Territoire an en anert. Et deckt och berechtegt Wuerenbewegungen tëscht der EU an Nordirland mat XI TVA Zuelen. E Verkeefer baséiert a Groussbritannien, Kanada oder Norwegen kann dësen Workflow benotzen wann Dir vun engem berechtegte Lagerhaus mat enger verifizéierter TVA Registréierung fir dat Territoire verschéckt. Domesch Bestellungen an direkt Sendungen aus Groussbritannien (England, Schottland a Wales), Kanada oder Norwegen verfollegen d'Steieren, déi am PrestaShop konfiguréiert sinn. Import TVA an Zollverfahren erfuerderen eng separat Opstellung.

## Dokumentatioun an Downloads

- [Englesch technesch Dokumentatioun](README.md)
- [Steier Ofdeckung a Grenzen (Englesch)](TAX_COVERAGE.md)
- [GitHub verëffentlecht](https://github.com/JOO-INTERNET-MEDIA-LTD/jooim_vat_manager/releases)
- [Rapport e Problem](https://github.com/JOO-INTERNET-MEDIA-LTD/jooim_vat_manager/issues/new/choose)
- [Joobox Module License 1.0](LICENSE)

D'Lizenz erfuerdert e sichtbare, klickbare joobox.eu Link am Storefront Fousszeil.
