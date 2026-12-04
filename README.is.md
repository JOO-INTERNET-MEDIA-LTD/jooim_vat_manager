# Staðfesting VSK-númers

Staðfestu virðisaukaskattsnúmer í gegnum VIES og endurreiknaðu virðisaukaskatt fyrir gjaldgeng viðskiptakaup yfir landamæri.

JOObox VAT Manager er eining fyrir PrestaShop 8.x og 9.x. Það athugar VSK-auðkennisnúmer í gegnum VIES og getur endurreiknað heildartöluna fyrir gjaldgengar viðskiptapantanir yfir landamæri. Í multishop hefur hver verslun sína eigin seljandasnið og stillingar. Einingin krefst 64-bita PHP 8.1 eða nýrri. Notaðu PHP útgáfu sem studd er af PrestaShop útgáfunni þinni.

## Settu upp PrestaShop eininguna

Hladdu niður uppsetningu ZIP og SHA-256 eftirlitssummanum frá GitHub útgáfueignunum. Staðfestu eftirlitssumman og hladdu upp uppsetningar ZIP í gegnum Module Manager. Sjálfvirku GitHub heimildasöfnin eru fyrir forritara.

## Stilltu VIES og VSK fyrir ESB viðskiptapantanir

1. **Stillingar · Sendingarvöruhús**. Í multishop skaltu fyrst velja búðina. Opnaðu Stillingar, bættu við söluaðilaprófíl og sláðu inn skráð fyrirtækisheiti. Í Senda vöruhús skaltu bæta við einu vöruhúsi. Sláðu inn land eða svæði og póstnúmer vöruhússins.
2. **Vista og staðfesta VSK-númer**. Notaðu VSK-auðkennisnúmer seljanda sem gefið er út fyrir vöruhúsasvæðið. Ef vöruhúsið notar sérstaka skráningu skal slá inn númer þess í vöruhúsahlutanum. Notaðu Vista og staðfestu VSK-númer. Þegar prófíllinn er tilbúinn verður hann valinn í stillingum pöntunarformsins. Endurnýjaðu VIES staðfestingu á 30 daga fresti.
3. **Pantanir fyrir fyrirtæki í ESB**. Virkjaðu eiginleikann fyrir verslunina, veldu seljandasniðið og virka sendingaraðilann, veldu að minnsta kosti einn samhæfan greiðslumáta og vistaðu. Þetta pöntunarferli notar venjulegar efnisvörur, eina pakka og staðlaða margþrepa PrestaShop pöntunarformið.

## Keyrðu prufupöntun og skoðaðu hana í Back Office

Í prófunarbúð, sláðu inn kaupandafyrirtækið og VIES-staðfest VSK-númer þess í innheimtu heimilisfanginu. Veldu afhendingu til virðisaukaskattssvæðis kaupanda utan virðisaukaskattssvæðis vöruhússins og staðfestu stilltan flutningsaðila. Á greiðsluþrepinu berðu saman endurreiknaða heildartölu við pöntun og reikning.

**Endurskoðun virðisaukaskatts.** Pantanalistinn sýnir virðisaukaskattsendurskoðun dálk fyrir pantanir þar sem einingin beitti undanþágu. Opnaðu pöntunina til að staðfesta upplýsingar um fyrirtækið, bæði VSK-númer og afhendingu. Merktu umsögnina lokið þegar þú hefur athugað upplýsingarnar. Greiðsla og uppfylling halda eigin stöðu.

## Stuðlar virðisaukaskattsleiðir

Einingin nær yfir gjaldgengar viðskiptasendingar frá einu studdu virðisaukaskattssvæði ESB til annars. Það tekur einnig til gjaldgengra vöruflutninga milli ESB og Norður-Írlands með því að nota XI VSK-númer. Seljandi með aðsetur í Bretlandi, Kanada eða Noregi getur notað þetta verkflæði þegar hann sendir frá viðurkenndu vöruhúsi með staðfesta virðisaukaskattsskráningu fyrir það landsvæði. Innlendar pantanir og beinar sendingar frá Bretlandi (Englandi, Skotlandi og Wales), Kanada eða Noregi fylgja sköttum sem stillt er upp í PrestaShop. Innflutningsvirðisaukaskattur og tollaferli krefjast sérstakrar uppsetningar.

## Skjöl og niðurhal

- [Ensk tækniskjöl](README.md)
- [Skattavernd og takmörk (enska)](TAX_COVERAGE.md)
- [GitHub gefur út](https://github.com/JOO-INTERNET-MEDIA-LTD/jooim_vat_manager/releases)
- [Tilkynna vandamál](https://github.com/JOO-INTERNET-MEDIA-LTD/jooim_vat_manager/issues/new/choose)
- [Joobox Module License 1.0](LICENSE)

Leyfið krefst sýnilegan, smellanlegan joobox.eu tengil í síðufæti verslunarinnar.
