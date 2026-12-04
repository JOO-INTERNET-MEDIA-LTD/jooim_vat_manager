# ALV-tunnisteen tarkistus

Tarkista ALV-numerot VIES:n kautta ja laske arvonlisävero uudelleen hyväksytyille rajatylittäville yritysostoille.

JOObox VAT Manager on moduuli PrestaShop 8.x:lle ja 9.x:lle. Se tarkistaa ALV-tunnistenumerot VIES:n kautta ja voi laskea uudelleen hyväksyttävien rajat ylittävien yritystilausten kokonaissumman. Multishopissa jokaisella kaupalla on omat myyjäprofiilinsa ja -asetuksensa. Moduuli vaatii 64-bittisen PHP 8.1:n tai uudemman. Käytä PrestaShop-julkaisusi tukemaa PHP-versiota.

## Asenna PrestaShop-moduuli

Lataa asennus ZIP ja sen SHA-256-tarkistussumma GitHubin julkaisusisällöstä. Tarkista tarkistussumma ja lähetä asennus ZIP-tiedosto Module Managerin kautta. Automaattiset GitHub-lähdearkistot ovat kehittäjille.

## Määritä VIES ja ALV EU:n yritystilauksille

1. **Asetukset · Lähetysvarastot**. Multishopissa valitse ensin kauppa. Avaa Asetukset, lisää myyjäprofiili ja kirjoita rekisteröity yrityksen nimi. Lisää lähetysvarastoihin yksi varasto. Anna kyseisen varaston maa tai alue ja postinumero.
2. **Tallenna ja tarkista ALV-tunniste**. Käytä myyjän varastoalueelle myönnettyä ALV-tunnusta. Jos varastolla on erillinen rekisteröinti, syötä sen numero varasto-osioon. Käytä Tallenna ja vahvista ALV-numero. Kun profiili on valmis, se on valittavissa tilauslomakkeen asetuksista. Uusi VIES-vahvistus 30 päivän välein.
3. **EU-yritysten tilaukset**. Ota ominaisuus käyttöön kaupassa, valitse myyjäprofiili ja aktiivinen toimitusoperaattori, valitse vähintään yksi yhteensopiva maksutapa ja tallenna. Tämä tilausprosessi käyttää tavallisia fyysisiä tavaroita, yhtä pakettia ja tavallista monivaiheista PrestaShop-tilauslomaketta.

## Suorita testitilaus ja tarkista se Back Officessa

Syötä testiliikkeessä laskutusosoitteeseen ostajayritys ja sen VIES-vahvistettu ALV-numero. Valitse toimitus ostajan ALV-alueelle varaston ALV-alueen ulkopuolelle ja vahvista määritetty kuljetuspalvelu. Vertaa maksuvaiheessa uudelleen laskettua loppusummaa tilaukseen ja laskuun.

**ALV-tarkistus.** Tilaukset-luettelo näyttää ALV-tarkistussarakkeen tilauksille, joissa moduuli sovelsi vapautusta. Avaa tilaus tarkistaaksesi yrityksen tiedot, sekä ALV-numerot että toimitus. Merkitse tarkistus valmiiksi, kun olet tarkistanut tiedot. Maksaminen ja täyttäminen säilyttävät oman tilansa.

## Tuetut ALV-reitit

Moduuli kattaa tukikelpoiset yrityslähetykset yhdeltä tuetulta EU:n ALV-alueelta toiselle. Se kattaa myös tukikelpoiset tavaraliikkeet EU:n ja Pohjois-Irlannin välillä käyttäen XI ALV-numeroita. Yhdistyneeseen kuningaskuntaan, Kanadaan tai Norjaan sijoittautunut myyjä voi käyttää tätä työnkulkua toimittaessaan kelvollisesta varastosta, jolla on vahvistettu ALV-rekisteröinti kyseisellä alueella. Kotimaan tilaukset ja suorat lähetykset Isosta-Britanniasta (Englanti, Skotlanti ja Wales), Kanadasta tai Norjasta noudattavat PrestaShopissa määritettyjä veroja. Tuonnin ALV- ja tullimenettelyt vaativat erillisen asennuksen.

## Dokumentaatio ja lataukset

- [Englanninkielinen tekninen dokumentaatio](README.md)
- [Veroturva ja rajat (englanniksi)](TAX_COVERAGE.md)
- [GitHub julkaistaan](https://github.com/JOO-INTERNET-MEDIA-LTD/jooim_vat_manager/releases)
- [Ilmoita ongelmasta](https://github.com/JOO-INTERNET-MEDIA-LTD/jooim_vat_manager/issues/new/choose)
- [Joobox Module License 1.0](LICENSE)

Lisenssi vaatii näkyvän, napsautettavan joobox.eu-linkin liikkeen alatunnisteessa.
