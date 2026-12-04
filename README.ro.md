# Verificarea numărului de TVA

Verificați numerele de TVA prin VIES și recalculați TVA-ul pentru achizițiile comerciale transfrontaliere eligibile.

JOObox VAT Manager este un modul pentru PrestaShop 8.x și 9.x. Verifică numerele de identificare în scopuri de TVA prin VIES și poate recalcula totalul pentru comenzile comerciale transfrontaliere eligibile. În multishop, fiecare magazin are propriile profiluri și setări de vânzător. Modulul necesită PHP 8.1 pe 64 de biți sau o versiune ulterioară. Utilizați o versiune PHP acceptată de versiunea dvs. PrestaShop.

## Instalați modulul PrestaShop

Descărcați fișierul ZIP de instalare și suma de control SHA-256 a acestuia din elementele de ediție GitHub. Verificați suma de verificare și încărcați fișierul ZIP de instalare prin Module Manager. Arhivele surse automate GitHub sunt pentru dezvoltatori.

## Configurați VIES și TVA pentru comenzile comerciale din UE

1. **Setări · Depozite de expediere**. În multishop, mai întâi selectați magazinul. Deschideți Setări, adăugați un profil de vânzător și introduceți numele companiei înregistrate. În depozitele de expediere, adăugați un depozit. Introduceți țara sau regiunea și codul poștal al depozitului respectiv.
2. **Salvează și verifică numărul de TVA**. Utilizați numărul de identificare TVA al vânzătorului emis pentru teritoriul depozitului. Dacă depozitul folosește o înregistrare separată, introduceți numărul acestuia în secțiunea Depozit. Utilizați Salvați și verificați numărul de TVA. Când profilul este gata, acesta devine selectabil în setările formularului de comandă. Reînnoiește verificarea VIES la fiecare 30 de zile.
3. **Comenzi pentru firmele din UE**. Activați funcția pentru magazin, selectați profilul vânzătorului și transportatorul de livrare activ, alegeți cel puțin o metodă de plată compatibilă și salvați. Acest proces de comandă utilizează bunuri fizice obișnuite, un pachet și formularul standard de comandă PrestaShop în mai mulți pași.

## Rulați o comandă de testare și examinați-o în Back Office

Într-un magazin de testare, introduceți compania cumpărător și numărul său de TVA confirmat de VIES în adresa de facturare. Alegeți livrarea către teritoriul TVA al cumpărătorului în afara teritoriului TVA al depozitului și confirmați operatorul de transport configurat. La pasul de plată, comparați totalul recalculat cu comanda și factura.

**Revizuirea TVA.** Lista Comenzi arată o coloană de revizuire a TVA pentru comenzile pentru care modulul a aplicat scutirea. Deschideți comanda pentru a verifica detaliile companiei, atât numerele de TVA, cât și livrarea. Marcați revizuirea ca finală când ați verificat informațiile. Plata și onorarea își păstrează propriile stări.

## Rute de TVA acceptate

Modulul acoperă transporturile comerciale eligibile dintr-un teritoriu acceptat de TVA din UE către altul. De asemenea, acoperă mișcările de mărfuri eligibile între UE și Irlanda de Nord folosind numerele de TVA XI. Un vânzător cu sediul în Regatul Unit, Canada sau Norvegia poate folosi acest flux de lucru atunci când expediază dintr-un depozit eligibil cu o înregistrare TVA verificată pentru acel teritoriu. Comenzile interne și expedițiile directe din Marea Britanie (Anglia, Scoția și Țara Galilor), Canada sau Norvegia urmează taxele configurate în PrestaShop. TVA-ul de import și procedurile vamale necesită o configurare separată.

## Documentație și descărcări

- [Documentație tehnică în limba engleză](README.md)
- [Acoperire și limite fiscale (engleză)](TAX_COVERAGE.md)
- [Lansări GitHub](https://github.com/JOO-INTERNET-MEDIA-LTD/jooim_vat_manager/releases)
- [Raportați o problemă](https://github.com/JOO-INTERNET-MEDIA-LTD/jooim_vat_manager/issues/new/choose)
- [Joobox Module License 1.0](LICENSE)

Licența necesită un link joobox.eu vizibil și pe care se poate face clic în subsolul magazinului.
