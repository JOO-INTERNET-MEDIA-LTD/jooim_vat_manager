# PVM mokėtojo numerio tikrinimas

Patikrinkite PVM mokėtojo numerius per VIES ir perskaičiuokite PVM tinkamiems tarpvalstybiniams verslo pirkimams.

JOObox VAT Manager yra PrestaShop 8.x ir 9.x modulis. Jis tikrina PVM mokėtojo kodus per VIES ir gali perskaičiuoti bendrą tinkamų tarptautinių verslo užsakymų sumą. Daugelyje parduotuvių kiekviena parduotuvė turi savo pardavėjo profilius ir nustatymus. Modulis reikalauja 64 bitų PHP 8.1 arba naujesnės versijos. Naudokite PHP versiją, kurią palaiko jūsų PrestaShop leidimas.

## Įdiekite PrestaShop modulį

Atsisiųskite diegimo ZIP failą ir jo SHA-256 kontrolinę sumą iš „GitHub“ leidimo išteklių. Patikrinkite kontrolinę sumą ir įkelkite diegimo ZIP failą naudodami modulių tvarkyklę. Automatiniai GitHub šaltinio archyvai skirti kūrėjams.

## Konfigūruokite VIES ir PVM ES verslo užsakymams

1. **Nustatymai · Išsiuntimo sandėliai**. Multishop, pirmiausia pasirinkite parduotuvę. Atidarykite nustatymus, pridėkite pardavėjo profilį ir įveskite registruotą įmonės pavadinimą. Išsiuntimo sandėliuose pridėkite vieną sandėlį. Įveskite to sandėlio šalį arba regioną ir pašto kodą.
2. **Išsaugoti ir patikrinti PVM mokėtojo kodą**. Naudokite pardavėjo PVM mokėtojo kodą, išduotą sandėlio teritorijai. Jei sandėlyje naudojama atskira registracija, sandėlio skiltyje įveskite jos numerį. Naudokite Išsaugoti ir patvirtinti PVM mokėtojo numerį. Kai profilis paruoštas, jį galima pasirinkti užsakymo formos nustatymuose. Atnaujinkite VIES patvirtinimą kas 30 dienų.
3. **Užsakymai ES įmonėms**. Įjunkite funkciją parduotuvėje, pasirinkite pardavėjo profilį ir aktyvų pristatymo vežėją, pasirinkite bent vieną suderinamą mokėjimo būdą ir išsaugokite. Šiam užsakymo procesui naudojamos paprastos fizinės prekės, vienas siuntinys ir standartinė kelių žingsnių PrestaShop užsakymo forma.

## Vykdykite bandomąjį užsakymą ir peržiūrėkite jį „Back Office“.

Bandomojoje parduotuvėje atsiskaitymo adresu įveskite pirkėjo įmonę ir jos VIES patvirtintą PVM kodą. Pasirinkite pristatymą į pirkėjo PVM teritoriją už sandėlio PVM teritorijos ribų ir patvirtinkite sukonfigūruotą vežėją. Mokėjimo etape palyginkite perskaičiuotą sumą su užsakymu ir sąskaita faktūra.

**PVM peržiūra.** Užsakymų sąraše rodomas PVM peržiūros stulpelis užsakymams, kuriems modulis taikė lengvatą. Atidarykite užsakymą, kad patikrintumėte įmonės duomenis, PVM mokėtojo numerius ir pristatymą. Pažymėkite peržiūrą užbaigtą, kai patikrinsite informaciją. Mokėjimas ir įvykdymas išlaiko savo būsenas.

## Palaikomi PVM maršrutai

Modulis apima tinkamas verslo siuntas iš vienos remiamos ES PVM teritorijos į kitą. Ji taip pat apima reikalavimus atitinkančių prekių judėjimą tarp ES ir Šiaurės Airijos naudojant XI PVM numerius. JK, Kanadoje arba Norvegijoje įsikūręs pardavėjas gali naudoti šią darbo eigą siųsdamas iš tinkamo sandėlio, turinčio patvirtintą PVM registraciją toje teritorijoje. Vidaus užsakymai ir tiesioginės siuntos iš Didžiosios Britanijos (Anglijos, Škotijos ir Velso), Kanados ar Norvegijos taikomi PrestaShop sukonfigūruotais mokesčiais. Importo PVM ir muitinės procedūros reikalauja atskiro nustatymo.

## Dokumentacija ir atsisiuntimai

- [Angliška techninė dokumentacija](README.md)
- [Mokesčių aprėptis ir ribos (anglų k.)](TAX_COVERAGE.md)
- [„GitHub“ išleidžia](https://github.com/JOO-INTERNET-MEDIA-LTD/jooim_vat_manager/releases)
- [Pranešti apie problemą](https://github.com/JOO-INTERNET-MEDIA-LTD/jooim_vat_manager/issues/new/choose)
- [Joobox Module License 1.0](LICENSE)

Licencijai reikalinga matoma, spustelėjama joobox.eu nuoroda parduotuvės poraštėje.
