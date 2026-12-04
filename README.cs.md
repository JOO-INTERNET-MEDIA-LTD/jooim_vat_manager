# Ověřování DIČ

Ověřte DIČ prostřednictvím VIES a přepočítejte DPH pro způsobilé přeshraniční obchodní nákupy.

JOObox VAT Manager je modul pro PrestaShop 8.x a 9.x. Ověřuje DIČ ve VIES a u způsobilých přeshraničních B2B objednávek přepočítá částku bez DPH. V multishopu má každý obchod vlastní profily prodejců a nastavení. Modul vyžaduje 64bitové PHP 8.1 nebo novější. Použijte verzi PHP podporovanou vaší verzí PrestaShopu.

## Instalace modulu do PrestaShopu

Z příloh vydání na GitHubu stáhněte instalační ZIP a kontrolní součet SHA-256. Ověřte součet a ZIP nahrajte prostřednictvím Správce modulů. Automatický archiv Source code je určen vývojářům.

## Ověření DIČ a nastavení nákupu pro firmy z EU

1. **Nastavení · Expediční sklady**. V multishopu nejdříve vyberte obchod. V nastavení vytvořte profil prodejce s právním názvem firmy. V části Expediční sklady přidejte jeden sklad a zadejte zemi nebo region a PSČ tohoto skladu.
2. **Uložit a ověřit DIČ**. Použijte DIČ pro území skladu. Pokud má prodejce pro sklad samostatnou registraci, zadejte její číslo v části Expediční sklady. Klikněte na Uložit a ověřit DIČ. Po úspěšném ověření a doplnění profilu ho lze vybrat v nastavení pokladny. Ověření ve VIES obnovujte každých 30 dní.
3. **Nákup pro firmy z EU**. Povolte nákup pro firmy z EU, vyberte připravený profil, aktivního dopravce a alespoň jednu kompatibilní platbu. Potvrďte podmínky expedice a uložte nastavení. Funkce je určena pro běžné fyzické zboží, jednu zásilku a standardní vícekrokovou pokladnu PrestaShopu.

## Zkušební objednávka a kontrola DPH

V testovacím obchodě zadejte do fakturační adresy firmu a DIČ potvrzené ve VIES. Nastavte doručení na stejné území DPH jako fakturační adresu a mimo území skladu. Potvrďte nastaveného dopravce. V kroku Platba zkontrolujte přepočtenou částku a porovnejte ji s objednávkou a fakturou.

**Kontrola DPH.** Sloupec Kontrola DPH v seznamu objednávek označuje případy, kdy modul uplatnil osvobození. Otevřete objednávku, ověřte firemní údaje, obě DIČ a doručení a označte kontrolu za dokončenou. Platba a vyřízení objednávky mají vlastní stavy.

## Podporované zásilky a daňové režimy

Modul podporuje způsobilé B2B zásilky mezi podporovanými územími DPH v EU a způsobilé dodávky mezi EU a Severním Irskem s registrací XI. Prodejce z UK, Kanady nebo Norska může funkci využít se skladem na podporovaném území a ověřeným DIČ pro místo expedice. Tuzemské objednávky a přímé zásilky z Velké Británie, Kanady či Norska používají daně nastavené v PrestaShopu. Dovozní DPH a celní postupy se řeší samostatně.

## Dokumentace a stahování

- [Anglická technická dokumentace](README.md)
- [Daňové pokrytí a limity (anglicky)](TAX_COVERAGE.md)
- [Vydání GitHubu](https://github.com/JOO-INTERNET-MEDIA-LTD/jooim_vat_manager/releases)
- [Nahlásit problém](https://github.com/JOO-INTERNET-MEDIA-LTD/jooim_vat_manager/issues/new/choose)
- [Joobox Module License 1.0](LICENSE)

Licence vyžaduje viditelný odkaz na joobox.eu v patičce obchodu.
