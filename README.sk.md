# JOObox VAT Manager – Modul PrestaShop na overovanie IČ DPH vo VIES a B2B objednávky bez DPH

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

## Podporované trasy a daňové režimy

Modul podporuje oprávnené B2B zásielky medzi podporovanými územiami DPH v EÚ a oprávnené dodávky medzi EÚ a Severným Írskom s registráciou XI. Predajca z UK, Kanady alebo Nórska môže túto funkciu využiť so skladom na podporovanom území a overeným IČ DPH pre miesto expedície. Pri domácich objednávkach a priamych zásielkach z Veľkej Británie, Kanady či Nórska platia dane nastavené v PrestaShope. Dovozná DPH a colné postupy sa riešia samostatne.

## Dokumentácia a stiahnutie

- [Anglická technická dokumentácia](README.md)
- [Daňové pokrytie a limity (anglicky)](TAX_COVERAGE.md)
- [Vydania na GitHube](https://github.com/JOO-INTERNET-MEDIA-LTD/jooim_vat_manager/releases)
- [Nahlásiť problém](https://github.com/JOO-INTERNET-MEDIA-LTD/jooim_vat_manager/issues/new/choose)
- [Joobox Module License 1.0](LICENSE)

Licencia vyžaduje viditeľný klikateľný odkaz joobox.eu v pätičke obchodu.
