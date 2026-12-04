# Adószám ellenőrzése

Ellenőrizze az ÁFA-számokat a VIES-en keresztül, és számolja újra az ÁFA-t a határokon átnyúló, támogatható üzleti vásárlások esetén.

A JOObox VAT Manager a PrestaShop 8.x és 9.x modulja. A VIES-en keresztül ellenőrzi az áfaazonosító számokat, és újra tudja számítani a határokon átnyúló, támogatható üzleti megrendelések végösszegét. A multishopban minden üzletnek saját eladói profilja és beállításai vannak. A modulhoz 64 bites PHP 8.1 vagy újabb szükséges. Használjon a PrestaShop kiadása által támogatott PHP-verziót.

## Telepítse a PrestaShop modult

Töltse le a telepítési ZIP-fájlt és annak SHA-256 ellenőrző összegét a GitHub kiadási eszközei közül. Ellenőrizze az ellenőrző összeget, és töltse fel a telepítési ZIP-fájlt a Modulkezelőn keresztül. Az automatikus GitHub-forrásarchívumok a fejlesztők számára készültek.

## Konfigurálja a VIES-t és az áfát az EU-s üzleti megrendelésekhez

1. **Beállítások · Feladási raktárak**. Multishopban először válassza ki az üzletet. Nyissa meg a Beállításokat, adjon hozzá eladói profilt, és adja meg a regisztrált vállalkozás nevét. A Feladó raktárakban adjon hozzá egy raktárt. Adja meg az adott raktár országát vagy régióját és irányítószámát.
2. **Adószám mentése és ellenőrzése**. Használja a raktárterületre kiadott eladói áfaazonosító számot. Ha a raktár külön regisztrációt használ, írja be a számát a raktár részbe. Használja az Áfaszám mentése és ellenőrzése lehetőséget. Amikor a profil készen van, kiválaszthatóvá válik a megrendelőlap beállításaiban. Újítsa meg a VIES-ellenőrzést 30 naponta.
3. **Rendelés EU-s vállalkozásoknak**. Engedélyezze a szolgáltatást az üzlet számára, válassza ki az eladói profilt és az aktív kézbesítési szolgáltatót, válasszon legalább egy kompatibilis fizetési módot, és mentse. Ez a rendelési folyamat közönséges fizikai árut, egy csomagot és a szabványos többlépcsős PrestaShop megrendelőlapot használ.

## Futtasson tesztrendelést, és tekintse át a Back Office-ban

Egy tesztüzletben a számlázási címben adja meg a vásárló céget és annak VIES által megerősített adószámát. Válassza ki a vevő ÁFA-területére történő szállítást a raktár áfa-területén kívül, és erősítse meg a beállított fuvarozót. A fizetési lépésnél hasonlítsa össze az újraszámított végösszeget a megrendeléssel és a számlával.

**ÁFA felülvizsgálat.** A Rendelések listában egy ÁFA-ellenőrzési oszlop látható azon rendeléseknél, amelyeknél a modul mentességet alkalmazott. Nyissa meg a megrendelést, hogy ellenőrizze a cég adatait, mind az adószámokat, mind a szállítást. Jelölje meg a felülvizsgálatot befejezettnek, ha ellenőrizte az információkat. A fizetés és a teljesítés megtartja saját állapotát.

## Támogatott ÁFA útvonalak

A modul a támogatható üzleti szállítmányokat fedi le egyik támogatott EU ÁFA területről a másikra. Lefedi az EU és Észak-Írország közötti támogatható árumozgásokat is, XI. héaszámok használatával. Az Egyesült Királyságban, Kanadában vagy Norvégiában székhellyel rendelkező eladó használhatja ezt a munkafolyamatot, amikor az adott területre érvényes, igazolt áfaregisztrációval rendelkező, jogosult raktárból szállít. A Nagy-Britanniából (Anglia, Skócia és Wales), Kanadából vagy Norvégiából érkező belföldi megrendelések és közvetlen szállítmányok a PrestaShopban beállított adókat követik. Az import áfa- és vámeljárásai külön beállítást igényelnek.

## Dokumentáció és letöltések

- [Angol műszaki dokumentáció](README.md)
- [Adófedezet és korlátok (angol)](TAX_COVERAGE.md)
- [Megjelenik a GitHub](https://github.com/JOO-INTERNET-MEDIA-LTD/jooim_vat_manager/releases)
- [Probléma bejelentése](https://github.com/JOO-INTERNET-MEDIA-LTD/jooim_vat_manager/issues/new/choose)
- [Joobox Module License 1.0](LICENSE)

A licenchez egy látható, kattintható joobox.eu hivatkozás szükséges a kirakat láblécében.
