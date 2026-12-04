# Preverjanje identifikacijske številke za DDV

Preverite številke za DDV prek VIES in ponovno izračunajte DDV za upravičene čezmejne poslovne nakupe.

JOObox VAT Manager je modul za PrestaShop 8.x in 9.x. Preverja identifikacijske številke za DDV prek VIES in lahko ponovno izračuna skupno vsoto za primerna čezmejna poslovna naročila. V multishopu ima vsaka trgovina svoje profile prodajalcev in nastavitve. Modul zahteva 64-bitni PHP 8.1 ali novejši. Uporabite različico PHP, ki jo podpira vaša izdaja PrestaShop.

## Namestite modul PrestaShop

Prenesite namestitveni ZIP in njegovo kontrolno vsoto SHA-256 iz sredstev izdaje GitHub. Preverite kontrolno vsoto in naložite namestitveni ZIP prek upravitelja modulov. Samodejni izvorni arhivi GitHub so za razvijalce.

## Konfigurirajte VIES in DDV za poslovna naročila v EU

1. **Nastavitve · Odpremna skladišča**. V multishopu najprej izberite trgovino. Odprite Nastavitve, dodajte profil prodajalca in vnesite registrirano ime podjetja. V Odpremna skladišča dodajte eno skladišče. Vnesite državo ali regijo in poštno številko tega skladišča.
2. **Shrani in preveri identifikacijsko številko za DDV**. Uporabite identifikacijsko številko za DDV prodajalca, izdano za območje skladišča. Če skladišče uporablja ločeno registracijo, vnesite njeno številko v razdelek skladišča. Uporabite Shrani in preveri številko za DDV. Ko je profil pripravljen, ga lahko izberete v nastavitvah naročilnice. Preverjanje VIES obnovite vsakih 30 dni.
3. **Naročila za podjetja iz EU**. Omogočite funkcijo za trgovino, izberite profil prodajalca in aktivnega dostavljalca, izberite vsaj eno združljivo plačilno sredstvo in prihranite. Ta postopek naročanja uporablja običajno fizično blago, en paket in standardno večstopenjsko naročilnico PrestaShop.

## Zaženite testno naročilo in ga preglejte v zaledni pisarni

V testni trgovini v naslov za izstavitev računa vnesite podjetje kupca in njegovo davčno številko, potrjeno s strani VIES. Izberite dostavo na kupčevo območje DDV izven območja DDV skladišča in potrdite konfiguriranega prevoznika. Na koraku plačila primerjajte preračunano vsoto z naročilom in računom.

**DDV pregled.** Seznam naročil prikazuje stolpec za pregled DDV za naročila, kjer je modul uporabil oprostitev. Odprite naročilo, da preverite podatke o podjetju, številko DDV in dostavo. Ko preverite podatke, označite pregled kot dokončan. Plačilo in izpolnitev ohranita svoja statusa.

## Podprte poti za DDV

Modul zajema upravičene poslovne pošiljke z enega podprtega ozemlja EU z DDV na drugega. Zajema tudi upravičena gibanja blaga med EU in Severno Irsko z uporabo številke DDV XI. Prodajalec s sedežem v Združenem kraljestvu, Kanadi ali na Norveškem lahko uporabi ta potek dela pri pošiljanju iz primernega skladišča s preverjeno registracijo DDV za to ozemlje. Domača naročila in neposredne pošiljke iz Velike Britanije (Anglije, Škotske in Walesa), Kanade ali Norveške upoštevajo davke, konfigurirane v PrestaShop. Uvozni DDV in carinski postopki zahtevajo ločeno nastavitev.

## Dokumentacija in prenosi

- [Angleška tehnična dokumentacija](README.md)
- [Davčno kritje in omejitve (angleščina)](TAX_COVERAGE.md)
- [Izdaje GitHub](https://github.com/JOO-INTERNET-MEDIA-LTD/jooim_vat_manager/releases)
- [Prijavite težavo](https://github.com/JOO-INTERNET-MEDIA-LTD/jooim_vat_manager/issues/new/choose)
- [Joobox Module License 1.0](LICENSE)

Licenca zahteva vidno povezavo joobox.eu, ki jo je mogoče klikniti, v nogi izložbe trgovine.
