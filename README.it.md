# Verifica della partita IVA

Verificare le partite IVA tramite VIES e ricalcolare l'IVA per gli acquisti aziendali transfrontalieri ammissibili.

JOObox VAT Manager è un modulo per PrestaShop 8.xe 9.x. Controlla i numeri di identificazione IVA tramite VIES e può ricalcolare il totale degli ordini commerciali transfrontalieri ammissibili. Nel multinegozio, ogni negozio ha i propri profili e impostazioni del venditore. Il modulo richiede PHP 8.1 a 64 bit o successivo. Utilizza una versione PHP supportata dalla tua versione PrestaShop.

## Installa il modulo PrestaShop

Scarica lo ZIP di installazione e il relativo checksum SHA-256 dalle risorse di rilascio di GitHub. Verificare il checksum e caricare lo ZIP di installazione tramite Module Manager. Gli archivi automatici dei sorgenti GitHub sono per gli sviluppatori.

## Configura VIES e IVA per gli ordini commerciali dell'UE

1. **Impostazioni · Magazzini di spedizione**. In Multishop, seleziona prima il negozio. Apri Impostazioni, aggiungi un profilo venditore e inserisci il nome dell'azienda registrata. In Magazzini di spedizione aggiungere un magazzino. Inserisci il paese o la regione e il codice postale di quel magazzino.
2. **Salva e verifica la partita IVA**. Utilizza il numero di identificazione IVA del venditore emesso per il territorio del magazzino. Se il magazzino utilizza una registrazione separata, inserisci il suo numero nella sezione magazzino. Utilizza Salva e verifica la partita IVA. Quando il profilo è pronto, diventa selezionabile nelle impostazioni del modulo d'ordine. Rinnova la verifica VIES ogni 30 giorni.
3. **Ordini per aziende dell’UE**. Abilita la funzionalità per il negozio, seleziona il profilo venditore e il corriere attivo, scegli almeno un metodo di pagamento compatibile e risparmia. Questo processo di ordine utilizza beni fisici ordinari, un pacco e il modulo d'ordine PrestaShop multifase standard.

## Esegui un ordine di prova e rivedilo nel Back Office

In un negozio di prova, inserisci l'azienda acquirente e la sua partita IVA confermata dal VIES nell'indirizzo di fatturazione. Scegli la consegna nel territorio IVA dell'acquirente al di fuori del territorio IVA del magazzino e conferma il corriere configurato. Nella fase di pagamento, confronta il totale ricalcolato con l'ordine e la fattura.

**Revisione IVA.** L'elenco Ordini mostra una colonna di revisione IVA per gli ordini in cui il modulo ha applicato l'esenzione. Apri l'ordine per verificare i dati aziendali, sia la partita IVA che la consegna. Contrassegna la revisione come completata dopo aver controllato le informazioni. Il pagamento e l'adempimento mantengono il proprio status.

## Percorsi IVA supportati

Il modulo copre le spedizioni aziendali idonee da un territorio IVA dell'UE supportato a un altro. Copre anche i movimenti di merci ammissibili tra l'UE e l'Irlanda del Nord utilizzando i numeri IVA XI. Un venditore con sede nel Regno Unito, Canada o Norvegia può utilizzare questo flusso di lavoro quando effettua spedizioni da un magazzino idoneo con una registrazione IVA verificata per quel territorio. Gli ordini nazionali e le spedizioni dirette dalla Gran Bretagna (Inghilterra, Scozia e Galles), Canada o Norvegia seguono le tasse configurate in PrestaShop. L'IVA all'importazione e le procedure doganali richiedono una configurazione separata.

## Documentazione e download

- [Documentazione tecnica inglese](README.md)
- [Copertura fiscale e limiti (inglese)](TAX_COVERAGE.md)
- [Rilasci GitHub](https://github.com/JOO-INTERNET-MEDIA-LTD/jooim_vat_manager/releases)
- [Segnala un problema](https://github.com/JOO-INTERNET-MEDIA-LTD/jooim_vat_manager/issues/new/choose)
- [Joobox Module License 1.0](LICENSE)

La licenza richiede un collegamento joobox.eu visibile e cliccabile nel piè di pagina della vetrina.
