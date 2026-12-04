# Vérification du numéro de TVA

Vérifiez les numéros de TVA via VIES et recalculez la TVA pour les achats professionnels transfrontaliers éligibles.

JOObox VAT Manager est un module pour PrestaShop 8.x et 9.x. Il vérifie les numéros de TVA dans VIES et recalcule le total des commandes B2B transfrontalières éligibles. En mode multiboutique, chaque boutique conserve ses propres profils de vendeur et paramètres. Le module nécessite PHP 8.1 ou ultérieur en 64 bits, selon la version prise en charge par votre PrestaShop.

## Installer le module PrestaShop

Téléchargez le ZIP d'installation et sa somme de contrôle SHA-256 à partir des ressources de la version GitHub. Vérifiez la somme de contrôle et téléchargez le ZIP d'installation via Module Manager. Les archives sources automatiques de GitHub sont destinées aux développeurs.

## Configurer la vérification VIES et la TVA sur les commandes B2B dans l’UE

1. **Paramètres · Entrepôts d’expédition**. En multiboutique, sélectionnez d'abord la boutique. Ouvrez Paramètres, ajoutez un profil de vendeur et entrez le nom de l'entreprise enregistrée. Dans Entrepôts de répartition, ajoutez un entrepôt. Entrez le pays ou la région et le code postal de cet entrepôt.
2. **Enregistrer et vérifier le numéro de TVA**. Utilisez le numéro de TVA du vendeur pour le territoire de l’entrepôt. Si le vendeur dispose d’un numéro distinct pour ce territoire, renseignez-le dans la section de l’entrepôt. Cliquez sur Enregistrer et vérifier le numéro de TVA. Un profil complet et vérifié devient sélectionnable dans les paramètres de commande. Renouvelez la vérification VIES tous les 30 jours.
3. **Commandes des entreprises de l’UE**. Activez la fonctionnalité pour la boutique, sélectionnez le profil du vendeur et le transporteur actif, choisissez au moins un mode de paiement compatible et enregistrez. Ce processus de commande utilise des biens physiques ordinaires, un colis et le formulaire de commande PrestaShop standard en plusieurs étapes.

## Exécutez une commande test et examinez-la dans le Back Office

Dans une boutique test, saisissez l'entreprise acheteuse et son numéro de TVA confirmé par VIES dans l'adresse de facturation. Choisissez la livraison sur le territoire TVA de l'acheteur en dehors du territoire TVA de l'entrepôt et confirmez le transporteur configuré. A l'étape de paiement, comparez le total recalculé avec la commande et la facture.

**Révision de la TVA.** Dans Commandes, la colonne de vérification de TVA signale les commandes exonérées par le module. Ouvrez la commande et contrôlez les coordonnées de l’entreprise, les deux numéros de TVA et les données de livraison. Marquez la vérification comme terminée après le contrôle. Le paiement et la préparation de la commande ont leurs propres statuts.

## Itinéraires TVA pris en charge

Le module couvre les expéditions professionnelles éligibles d’un territoire de l’UE pris en charge par la TVA à un autre. Il couvre également les mouvements de marchandises éligibles entre l’UE et l’Irlande du Nord utilisant les numéros de TVA XI. Un vendeur basé au Royaume-Uni, au Canada ou en Norvège peut utiliser ce flux de travail lorsqu'il expédie depuis un entrepôt éligible avec un enregistrement de TVA vérifié pour ce territoire. Les commandes nationales et les expéditions directes depuis la Grande-Bretagne (Angleterre, Écosse et Pays de Galles), le Canada ou la Norvège suivent les taxes configurées dans PrestaShop. La TVA à l'importation et les procédures douanières nécessitent une configuration distincte.

## Documentation et téléchargements

- [Documentation technique en anglais](README.md)
- [Couverture fiscale et limites (anglais)](TAX_COVERAGE.md)
- [Versions de GitHub](https://github.com/JOO-INTERNET-MEDIA-LTD/jooim_vat_manager/releases)
- [Signaler un problème](https://github.com/JOO-INTERNET-MEDIA-LTD/jooim_vat_manager/issues/new/choose)
- [Joobox Module License 1.0](LICENSE)

La licence nécessite un lien joobox.eu visible et cliquable dans le pied de page de la vitrine.
