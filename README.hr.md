# Provjera PDV broja

Provjerite PDV brojeve putem VIES-a i ponovno izračunajte PDV za prihvatljive prekogranične poslovne kupnje.

JOObox VAT Manager je modul za PrestaShop 8.x i 9.x. Provjerava PDV identifikacijske brojeve putem VIES-a i može ponovno izračunati ukupni iznos za prihvatljive prekogranične poslovne naloge. U multishopu svaka trgovina ima svoje profile prodavača i postavke. Modul zahtijeva 64-bitni PHP 8.1 ili noviji. Upotrijebite PHP verziju koju podržava vaše PrestaShop izdanje.

## Instalirajte PrestaShop modul

Preuzmite instalacijski ZIP i njegovu SHA-256 kontrolnu sumu iz sredstava izdanja GitHub-a. Provjerite kontrolni zbroj i prenesite instalacijski ZIP putem Upravitelja modula. Automatske arhive izvora GitHub namijenjene su programerima.

## Konfigurirajte VIES i PDV za EU poslovne naloge

1. **Postavke · Otpremna skladišta**. U multishopu prvo odaberite trgovinu. Otvorite Postavke, dodajte profil prodavača i unesite registrirani naziv tvrtke. U Otpremna skladišta dodajte jedno skladište. Unesite državu ili regiju i poštanski broj tog skladišta.
2. **Spremi i provjeri PDV broj**. Koristite PDV identifikacijski broj prodavatelja izdan za područje skladišta. Ako skladište koristi zasebnu registraciju, unesite njen broj u rubriku skladište. Koristite Spremi i potvrdi PDV broj. Kada je profil spreman, moguće ga je odabrati u postavkama narudžbenice. Obnovite VIES verifikaciju svakih 30 dana.
3. **Narudžbe za tvrtke iz EU-a**. Omogućite značajku za trgovinu, odaberite profil prodavača i aktivnog dostavljača, odaberite barem jedan kompatibilni način plaćanja i uštedite. Ovaj postupak narudžbe koristi običnu fizičku robu, jednu pošiljku i standardni PrestaShop obrazac za narudžbu u više koraka.

## Pokrenite probnu narudžbu i pregledajte je u Back Officeu

U prodavaonici za testiranje unesite tvrtku kupca i njen PDV broj potvrđen od strane VIES-a u adresu za naplatu. Odaberite isporuku na kupčevo PDV područje izvan područja PDV-a skladišta i potvrdite konfiguriranog prijevoznika. Na koraku plaćanja usporedite preračunati iznos s narudžbom i računom.

**Pregled PDV-a.** Popis narudžbi prikazuje stupac pregleda PDV-a za narudžbe na koje je modul primijenio izuzeće. Otvorite narudžbu kako biste potvrdili podatke o tvrtki, PDV brojeve i isporuku. Označite pregled dovršenim kada provjerite podatke. Plaćanje i ispunjenje zadržavaju svoje statuse.

## Podržani pravci PDV-a

Modul pokriva prihvatljive poslovne pošiljke s jednog podržanog EU PDV teritorija na drugi. Također pokriva prihvatljiva kretanja robe između EU-a i Sjeverne Irske koristeći XI PDV brojeve. Prodavatelj sa sjedištem u Ujedinjenom Kraljevstvu, Kanadi ili Norveškoj može koristiti ovaj tijek rada kada otprema iz prihvatljivog skladišta s potvrđenom registracijom PDV-a za to područje. Domaće narudžbe i izravne isporuke iz Velike Britanije (Engleska, Škotska i Wales), Kanade ili Norveške slijede poreze konfigurirane u PrestaShopu. Uvozni PDV i carinski postupci zahtijevaju zasebno postavljanje.

## Dokumentacija i preuzimanja

- [Tehnička dokumentacija na engleskom jeziku](README.md)
- [Porezno pokriće i ograničenja (engleski)](TAX_COVERAGE.md)
- [GitHub izdanja](https://github.com/JOO-INTERNET-MEDIA-LTD/jooim_vat_manager/releases)
- [Prijavite problem](https://github.com/JOO-INTERNET-MEDIA-LTD/jooim_vat_manager/issues/new/choose)
- [Joobox Module License 1.0](LICENSE)

Licenca zahtijeva vidljivu vezu joobox.eu na koju se može kliknuti u podnožju izloga trgovine.
