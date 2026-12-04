# PVN numura pārbaude

Pārbaudiet PVN numurus, izmantojot VIES, un pārrēķiniet PVN piemērotiem pārrobežu uzņēmumu pirkumiem.

JOObox VAT Manager ir PrestaShop 8.x un 9.x modulis. Tas pārbauda PVN identifikācijas numurus, izmantojot VIES, un var pārrēķināt kopējo atbilstošo pārrobežu biznesa pasūtījumu summu. Multiveikalā katram veikalam ir savi pārdevēju profili un iestatījumi. Modulim nepieciešama 64 bitu PHP 8.1 vai jaunāka versija. Izmantojiet PHP versiju, ko atbalsta jūsu PrestaShop laidiens.

## Instalējiet PrestaShop moduli

Lejupielādējiet instalācijas ZIP un tā SHA-256 kontrolsummu no GitHub laidiena līdzekļiem. Pārbaudiet kontrolsummu un augšupielādējiet instalācijas ZIP, izmantojot Module Manager. Automātiskie GitHub avotu arhīvi ir paredzēti izstrādātājiem.

## Konfigurējiet VIES un PVN ES biznesa pasūtījumiem

1. **Iestatījumi · Nosūtīšanas noliktavas**. Vairākos veikalos vispirms atlasiet veikalu. Atveriet iestatījumus, pievienojiet pārdevēja profilu un ievadiet reģistrēto uzņēmuma nosaukumu. Nosūtīšanas noliktavās pievienojiet vienu noliktavu. Ievadiet šīs noliktavas valsti vai reģionu un pasta indeksu.
2. **Saglabāt un pārbaudīt PVN numuru**. Izmantojiet noliktavas teritorijai izsniegto pārdevēja PVN identifikācijas numuru. Ja noliktava izmanto atsevišķu reģistrāciju, noliktavas sadaļā ievadiet tās numuru. Izmantojiet Saglabāt un pārbaudīt PVN numuru. Kad profils ir gatavs, tas kļūst atlasāms pasūtījuma veidlapas iestatījumos. Atjaunojiet VIES verifikāciju ik pēc 30 dienām.
3. **Pasūtījumi ES uzņēmumiem**. Iespējojiet veikala funkciju, atlasiet pārdevēja profilu un aktīvo piegādes pārvadātāju, izvēlieties vismaz vienu saderīgu maksājuma veidu un saglabājiet. Šajā pasūtīšanas procesā tiek izmantotas parastās fiziskās preces, viena paka un standarta daudzpakāpju PrestaShop pasūtījuma veidlapa.

## Izpildiet testa pasūtījumu un pārskatiet to Back Office

Pārbaudes veikalā norēķinu adresē ievadiet pircēja uzņēmumu un tā VIES apstiprināto PVN numuru. Izvēlieties piegādi uz pircēja PVN teritoriju ārpus noliktavas PVN teritorijas un apstipriniet konfigurēto pārvadātāju. Maksājuma posmā salīdziniet pārrēķināto kopsummu ar pasūtījumu un rēķinu.

**PVN pārskatīšana.** Pasūtījumu sarakstā tiek rādīta PVN pārskatīšanas kolonna pasūtījumiem, kuriem modulis piemēroja atbrīvojumu. Atveriet pasūtījumu, lai pārbaudītu uzņēmuma informāciju, gan PVN numurus, gan piegādi. Atzīmējiet pārskatīšanu pabeigtu, kad esat pārbaudījis informāciju. Maksājums un izpilde saglabā savu statusu.

## Atbalstītie PVN maršruti

Modulis aptver atbilstošus uzņēmumu sūtījumus no vienas atbalstītās ES PVN teritorijas uz citu. Tas attiecas arī uz atbilstošu preču pārvietošanu starp ES un Ziemeļīriju, izmantojot XI PVN numurus. Pārdevējs, kas atrodas Apvienotajā Karalistē, Kanādā vai Norvēģijā, var izmantot šo darbplūsmu, sūtot preces no piemērotas noliktavas ar apstiprinātu PVN reģistrāciju šai teritorijai. Iekšzemes pasūtījumiem un tiešajiem sūtījumiem no Lielbritānijas (Anglijas, Skotijas un Velsas), Kanādas vai Norvēģijas tiek ievēroti PrestaShop konfigurētie nodokļi. Importa PVN un muitas procedūras ir jāiestata atsevišķi.

## Dokumentācija un lejupielādes

- [Tehniskā dokumentācija angļu valodā](README.md)
- [Nodokļu segums un ierobežojumi (angļu valodā)](TAX_COVERAGE.md)
- [GitHub izlaidumi](https://github.com/JOO-INTERNET-MEDIA-LTD/jooim_vat_manager/releases)
- [Ziņot par problēmu](https://github.com/JOO-INTERNET-MEDIA-LTD/jooim_vat_manager/issues/new/choose)
- [Joobox Module License 1.0](LICENSE)

Licencē ir nepieciešama redzama, noklikšķināma saite joobox.eu veikala mājaslapas kājenē.
