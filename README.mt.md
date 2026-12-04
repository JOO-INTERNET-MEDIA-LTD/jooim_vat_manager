# Verifika tan-numru tal-VAT

Ivverifika n-numri tal-VAT permezz tal-VIES u ikkalkula mill-ġdid il-VAT għal xiri kummerċjali transkonfinali eliġibbli.

JOObox VAT Manager huwa modulu għal PrestaShop 8.x u 9.x. Tiċċekkja n-numri ta' identifikazzjoni tal-VAT permezz tal-VIES u tista' terġa' tikkalkula t-total għal ordnijiet kummerċjali transkonfinali eliġibbli. Fil-multishop, kull ħanut għandu l-profili u s-settings tal-bejjiegħ tiegħu stess. Il-modulu jeħtieġ 64-bit PHP 8.1 jew aktar tard. Uża verżjoni PHP appoġġjata mir-rilaxx PrestaShop tiegħek.

## Installa l-modulu PrestaShop

Niżżel l-istallazzjoni ZIP u l-checksum SHA-256 tagħha mill-assi tar-rilaxx tal-GitHub. Ivverifika l-checksum u ittella 'l-istallazzjoni ZIP permezz ta' Module Manager. L-arkivji awtomatiċi tas-sors tal-GitHub huma għall-iżviluppaturi.

## Ikkonfigura VIES u VAT għal ordnijiet kummerċjali tal-UE

1. **Issettjar · Imħażen tad-dispaċċ**. F'multishop, l-ewwel agħżel il-ħanut. Iftaħ Settings, żid profil tal-bejjiegħ u daħħal l-isem tan-negozju reġistrat. Fl-imħażen tad-Dispaċċ, żid maħżen wieħed. Daħħal il-pajjiż jew ir-reġjun u l-kodiċi postali ta' dak il-maħżen.
2. **Issejvja u vverifika n-numru tal-VAT**. Uża n-numru ta' identifikazzjoni tal-VAT tal-bejjiegħ maħruġ għat-territorju tal-maħżen. Jekk il-maħżen juża reġistrazzjoni separata, daħħal in-numru tiegħu fit-taqsima tal-maħżen. Uża Save u vverifika n-numru tal-VAT. Meta l-profil ikun lest, isir magħżul fis-settings tal-formola tal-ordni. Ġedded il-verifika VIES kull 30 jum.
3. **Ordnijiet għan-negozji fl-UE**. Ippermetti l-karatteristika għall-ħanut, agħżel il-profil tal-bejjiegħ u t-trasportatur tal-kunsinna attiv, agħżel mill-inqas metodu ta 'ħlas kompatibbli wieħed u ssejvja. Dan il-proċess tal-ordni juża oġġetti fiżiċi ordinarji, pakkett wieħed u l-formola tal-ordni standard b'ħafna stadji PrestaShop.

## Mexxi ordni tat-test u rrevediha fil-Back Office

F'ħanut tat-test, daħħal il-kumpanija tax-xerrej u n-numru tal-VAT ikkonfermat mill-VIES tagħha fl-indirizz tal-kontijiet. Agħżel il-kunsinna fit-territorju tal-VAT tax-xerrej barra mit-territorju tal-VAT tal-maħżen u kkonferma t-trasportatur konfigurat. Fuq il-pass tal-ħlas, qabbel it-total ikkalkulat mill-ġdid mal-ordni u l-fattura.

**Reviżjoni tal-VAT.** Il-lista tal-Ordnijiet turi kolonna ta' reviżjoni tal-VAT għal ordnijiet fejn il-modulu applika l-eżenzjoni. Iftaħ l-ordni biex tivverifika d-dettalji tal-kumpanija, kemm in-numri tal-VAT kif ukoll il-kunsinna. Immarka r-reviżjoni lesta meta tkun iċċekkja l-informazzjoni. Il-ħlas u t-twettiq iżommu l-istatus tagħhom stess.

## Rotot tal-VAT appoġġjati

Il-modulu jkopri vjeġġi kummerċjali eliġibbli minn territorju tal-VAT tal-UE appoġġjat għal ieħor. Tkopri wkoll movimenti ta' oġġetti eliġibbli bejn l-UE u l-Irlanda ta' Fuq bl-użu ta' numri tal-VAT XI. Bejjiegħ ibbażat fir-Renju Unit, il-Kanada jew in-Norveġja jista’ juża dan il-fluss tax-xogħol meta jibgħat minn maħżen eliġibbli b’reġistrazzjoni tal-VAT verifikata għal dak it-territorju. Ordnijiet domestiċi u vjeġġi diretti mill-Gran Brittanja (l-Ingilterra, l-Iskozja u Wales), il-Kanada jew in-Norveġja jsegwu t-taxxi kkonfigurati fil-PrestaShop. Il-VAT ta' l-importazzjoni u l-proċeduri doganali jeħtieġu setup separat.

## Dokumentazzjoni u downloads

- [Dokumentazzjoni teknika bl-Ingliż](README.md)
- [Kopertura u limiti tat-taxxa (Ingliż)](TAX_COVERAGE.md)
- [GitHub joħroġ](https://github.com/JOO-INTERNET-MEDIA-LTD/jooim_vat_manager/releases)
- [Irrapporta problema](https://github.com/JOO-INTERNET-MEDIA-LTD/jooim_vat_manager/issues/new/choose)
- [Joobox Module License 1.0](LICENSE)

Il-liċenzja teħtieġ link joobox.eu viżibbli u li tista' tikklikkja fil-footer tal-maħżen.
