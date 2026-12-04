# Käibemaksukohustuslase numbri kontrollimine

Kontrollige käibemaksukohustuslasena numbreid VIES-i kaudu ja arvutage käibemaks ümber abikõlblike piiriüleste ettevõtete ostude puhul.

JOObox VAT Manager on moodul PrestaShop 8.x ja 9.x jaoks. See kontrollib käibemaksukohustuslasena registreerimise numbreid VIES-i kaudu ja saab ümber arvutada kõlblike piiriüleste äritellimuste kogusumma. Multishopis on igal poel oma müüjaprofiilid ja seaded. Moodul nõuab 64-bitist PHP 8.1 või uuemat versiooni. Kasutage PHP versiooni, mida teie PrestaShopi väljalase toetab.

## Installige PrestaShopi moodul

Laadige GitHubi väljalaskevaradest alla installi ZIP ja selle SHA-256 kontrollsumma. Kontrollige kontrollsummat ja laadige moodulihalduri kaudu üles installi ZIP. Automaatsed GitHubi allikaarhiivid on mõeldud arendajatele.

## Konfigureerige EL-i äritellimuste jaoks VIES ja käibemaks

1. **Seaded · Lähetuslaod**. Multishopis valige esmalt pood. Avage Seaded, lisage müüja profiil ja sisestage registreeritud ettevõtte nimi. Lähetusladudes lisage üks ladu. Sisestage selle lao riik või piirkond ja postiindeks.
2. **Salvesta ja kontrolli KMKR-numbrit**. Kasutage lao territooriumile väljastatud müüja käibemaksukohustuslase numbrit. Kui ladu kasutab eraldi registreeringut, sisestage lao lahtrisse selle number. Kasutage käsku Salvesta ja kinnita KMKR number. Kui profiil on valmis, muutub see tellimisvormi seadetes valitavaks. Uuendage VIES-i kinnitust iga 30 päeva järel.
3. **Tellimused ELi ettevõtetele**. Lubage poes funktsioon, valige müüja profiil ja aktiivne kohaletoimetaja, valige vähemalt üks ühilduv makseviis ja salvestage. See tellimisprotsess kasutab tavalisi füüsilisi kaupu, ühte pakki ja tavalist mitmeastmelist PrestaShopi tellimisvormi.

## Käivitage testtellimus ja vaadake see Back Office'is üle

Testpoes sisesta arveldusaadressile ostja ettevõte ja selle VIES-i kinnitatud KMKR number. Valige tarne ostja käibemaksu territooriumile väljaspool lao käibemaksu territooriumi ja kinnitage seadistatud vedaja. Makseetapil võrrelge ümberarvutatud kogusummat tellimuse ja arvega.

**Käibemaksu ülevaatus.** Tellimuste loendis kuvatakse käibemaksu ülevaatuse veerg tellimuste jaoks, mille puhul moodul kohaldas vabastust. Avage tellimus, et kontrollida ettevõtte andmeid, nii käibemaksukohuslaseid kui ka tarne. Märkige ülevaatus lõpetatuks, kui olete teabe kontrollinud. Maksmine ja täitmine säilitavad oma staatused.

## Toetatud käibemaksu marsruudid

Moodul hõlmab abikõlblikke ärisaadetisi ühelt toetatud EL-i käibemaksuterritooriumilt teisele. See hõlmab ka abikõlblike kaupade liikumist ELi ja Põhja-Iirimaa vahel, kasutades XI käibemaksukohustuslasena numbreid. Ühendkuningriigis, Kanadas või Norras asuv müüja saab seda töövoogu kasutada sobivast laost tarnimisel, millel on selle territooriumi kinnitatud käibemaksukohustuslase registreering. Siseriiklikud tellimused ja otsesaadetised Suurbritanniast (Inglismaa, Šotimaa ja Wales), Kanadast või Norrast järgivad PrestaShopis konfigureeritud makse. Impordi käibemaksu- ja tolliprotseduurid nõuavad eraldi seadistamist.

## Dokumentatsioon ja allalaadimine

- [Ingliskeelne tehniline dokumentatsioon](README.md)
- [Maksude katvus ja limiidid (inglise keeles)](TAX_COVERAGE.md)
- [GitHub vabastab](https://github.com/JOO-INTERNET-MEDIA-LTD/jooim_vat_manager/releases)
- [Teatage probleemist](https://github.com/JOO-INTERNET-MEDIA-LTD/jooim_vat_manager/issues/new/choose)
- [Joobox Module License 1.0](LICENSE)

Litsents nõuab nähtavat klikitavat joobox.eu linki poe jaluses.
