# Overovanie IČ DPH

Overujte IČ DPH cez VIES a prepočítavajte DPH pri oprávnených cezhraničných nákupoch firiem.

JOObox VAT Manager je modul pre PrestaShop 8.x a 9.x. Overuje IČ DPH cez VIES a pri oprávnených cezhraničných B2B objednávkach prepočíta sumu bez DPH. V multishope má každý obchod vlastné profily predajcov a nastavenia. Modul vyžaduje 64-bitové PHP 8.1 alebo novšie podľa podporovanej verzie vášho PrestaShopu.

## Inštalácia modulu do PrestaShopu

Z príloh vydania na GitHube si stiahnite inštalačný ZIP a kontrolný súčet SHA-256. Overte súčet a ZIP nahrajte cez Správcu modulov. Automatický archív Source code je určený pre vývojárov.

## Nastavenie overovania IČ DPH a nákupu pre firmy z EÚ

1. **Nastavenia · Expedičné sklady**. V multishope najskôr vyberte obchod. V nastaveniach vytvorte profil predajcu s právnym názvom firmy. Do časti Expedičné sklady pridajte jeden sklad a zadajte krajinu alebo región a PSČ tohto skladu.
2. **Uložiť a overiť IČ DPH**. Použite IČ DPH predajcu pre územie skladu. Ak má predajca pre sklad samostatnú registráciu, zadajte jej číslo v časti Expedičné sklady. Kliknite na Uložiť a overiť IČ DPH. Po úspešnom overení a doplnení profilu sa sprístupní v ponuke pokladne. Overenie vo VIES obnovujte každých 30 dní.
3. **Nákup pre firmy z EÚ**. Povoľte nákup pre firmy z EÚ, vyberte pripravený profil, aktívneho dopravcu a aspoň jednu kompatibilnú platbu. Potvrďte podmienky expedície a uložte nastavenia. Funkcia je určená pre bežný fyzický tovar, jednu zásielku a štandardnú viackrokovú pokladňu PrestaShopu.

## Skúšobná objednávka a kontrola DPH

V testovacom obchode zadajte do fakturačnej adresy firmu a IČ DPH potvrdené vo VIES. Nastavte doručenie na rovnaké územie DPH ako fakturačnú adresu a mimo územia skladu. Potvrďte nastaveného dopravcu. V kroku Platba skontrolujte prepočítanú sumu a porovnajte ju s objednávkou a faktúrou.

**Kontrola DPH.** V zozname objednávok označuje stĺpec Kontrola DPH objednávky, pri ktorých modul uplatnil oslobodenie. Otvorte objednávku, preverte firemné údaje, obe IČ DPH aj doručenie a označte kontrolu za dokončenú. Platba a vybavenie objednávky majú vlastné stavy.

## Riešenie najčastejších problémov

| Čo vidíte | Čo skontrolovať |
| --- | --- |
| Profil sa nedá vybrať | V tabuľke profilov pozrite stĺpec **Pripravenosť pre pokladňu**. Doplňte právny názov, práve jeden expedičný sklad s PSČ a IČ DPH potvrdené vo VIES pre územie skladu. |
| Stav **Čaká na overenie** alebo VIES číslo nepotvrdil | Kliknite na **Uložiť a overiť IČ DPH**. Ak číslo nebolo potvrdené, skontrolujte číslo, krajinu a povolenie na cezhraničný obchod. Pri nedostupnom registri skúste overenie neskôr. [Informácie Európskej komisie o VIES](https://europa.eu/youreurope/business/finance-and-tax/vat/check-vat-number-vies/index_sk.htm) |
| Zapnutie sa po uložení zrušilo | Pozrite hlásenie pri položke **Stav prepočtu DPH**. Nastavenia môžu byť uložené ako koncept, ak sú dane vypnuté alebo je zapnutý starší modul na spracovanie IČ DPH, iný správca dane alebo výpočet dane z dopravy a balenia podľa priemernej sadzby košíka. Odstráňte uvedenú prekážku, znova označte **Povoliť nákup pre firmy z EÚ v tomto obchode** a uložte. |
| Platobná metóda je nedostupná | Prečítajte si dôvod pri názve modulu. Skontrolujte kompatibilitu a povolenia platby pre konkrétny obchod, zákazníka, dopravu a menu. Pre nákup s oslobodením vyberte aspoň jednu dostupnú metódu. |
| Cena je stále s DPH | Potvrďte nastaveného dopravcu. Modulu nestačí prihlásenie zákazníka ani IČ DPH v profile. Fakturačná a dodacia adresa môžu mať odlišnú ulicu, ale musia byť na rovnakom území DPH mimo územia skladu. Pri nevyhovujúcej trase alebo neúspešnom overení zákazníka platia pravidlá obchodu. |
| Platbu treba potvrdiť znova | Skontrolujte aktuálnu sumu. Zmena košíka, adresy, dopravy alebo platby môže zneplatniť pôvodnú ponuku. Ponuka platí najviac desať minút alebo do vypršania overenia kupujúceho, podľa toho, čo nastane skôr. |
| Upravený profil prestal fungovať | Ak od overenia uplynulo 30 dní, overte IČ DPH znova. Potom opätovne uložte nastavenia pokladne, aby sa použila nová verzia profilu. |
| V objednávke chýba kontrola DPH | Po výmene staršieho balíka otvorte **Nastavenia** v príslušnom obchode. Skontrolujte práva zamestnanca a či má objednávka uložené rozhodnutie o oslobodení od DPH. |

Pri testovaní skúste aj domáce doručenie, neplatné IČ DPH a zmenu dopravcu tesne pred platbou. Pri každej povolenej platbe porovnajte sumu v pokladni, objednávke, PDF faktúre a podľa potreby v platobnej bráne. Pri vypnutí automatického oslobodenia odškrtnite **Povoliť nákup pre firmy z EÚ v tomto obchode** a uložte pokladňu. V multishope to urobte samostatne v každom dotknutom obchode.

## Podporované trasy a daňové režimy

Modul podporuje oprávnené B2B zásielky medzi podporovanými územiami DPH v EÚ a oprávnené dodávky medzi EÚ a Severným Írskom s registráciou XI. Predajca z UK, Kanady alebo Nórska môže túto funkciu využiť so skladom na podporovanom území a overeným IČ DPH pre miesto expedície. Pri domácich objednávkach a priamych zásielkach z Veľkej Británie, Kanady či Nórska platia dane nastavené v PrestaShope. Dovozná DPH a colné postupy sa riešia samostatne.

## Dokumentácia a stiahnutie

- [Anglická technická dokumentácia](README.md)
- [Daňové pokrytie a limity (anglicky)](TAX_COVERAGE.md)
- [Vydania na GitHube](https://github.com/JOO-INTERNET-MEDIA-LTD/jooim_vat_manager/releases)
- [Nahlásiť problém](https://github.com/JOO-INTERNET-MEDIA-LTD/jooim_vat_manager/issues/new/choose)
- [Joobox Module License 1.0](LICENSE)

Licencia vyžaduje viditeľný klikateľný odkaz joobox.eu v pätičke obchodu.
