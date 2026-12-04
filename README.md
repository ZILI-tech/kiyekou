# KIYèKOU — plateforme de gestion de marché (lots 1 et 2)

Application Laravel 13 (PHP 8.3 ou plus) prévue pour Laragon et MySQL. Elle présente le marché et ce qu'on y vend, recense les revendeuses et revendeurs par catégorie, secteur et type, gère les commandes avec QR code jusqu'au retrait, et compose des paniers avec le budget du client.

## Ce que contient le lot 1

**Site public (sans compte)**
- Accueil du marché : présentation, prix des produits de première nécessité, rayons.
- Catégories avec filtres par secteur (primaire, secondaire, tertiaire), type (détail, demi-gros, gros, formel, semi-formel, informel) et zone.
- Recherche d'un produit : boutiques, prix, emplacement, tri par prix ou par proximité. Les accents, majuscules et pluriels sont ignorés (« tomates » trouve « Tomate fraîche »). Les marchands du bon rayon qui n'affichent pas le produit sont proposés pour une commande par liste libre.
- Plan du marché, vitrine de chaque marchand (emplacement, itinéraire, appel, WhatsApp).

**Commande et retrait**
- Le client choisit des marchandises affichées et peut ajouter une liste libre (désignation + quantité) que le marchand chiffre.
- La commande donne un ticket avec un QR code et un code `KYK-XXXXXX`. Le marchand reçoit une notification avec les coordonnées du client.
- Le marchand accepte, fixe les prix manquants, marque la commande prête, puis scanne le QR code au retrait : il voit la commande, la remet, et la vente s'ajoute à ses chiffres (le stock baisse).
- Le client suit l'avancement sur la page du ticket et peut annuler tant que la commande n'est pas acceptée. Les commandes non retirées expirent après 48 h, et un même numéro ne peut avoir plus de 3 commandes en cours (modifiable dans les paramètres).

**Espace marchand (mobile)**
- Tableau de bord : commandes à traiter, ventes du jour comparées au même jour de la semaine passée, semaine en cours.
- Commandes, scanner (caméra ou saisie du code), marchandises avec catégorie, désignation, unité, prix et quantité (la quantité en stock est demandée aux boutiques et magasins), ventes sur place, statistiques journalières et hebdomadaires, fiche et emplacement.

**Agent recenseur**
- Inscription d'un marchand sur place en 4 étapes, avec la position GPS du téléphone (ou le point placé à la main sur la carte). Le marchand est visible tout de suite et reçoit son numéro et son code secret.

**Direction du marché**
- Tableau de bord du recensement : par catégorie, secteur, mode de vente, revendeuses et revendeurs, première nécessité, commandes et ventes.
- Inscriptions et changements d'emplacement à valider, fiches marchands (valider, refuser, suspendre, nouveau code), carte.
- Listes de classement modifiables : catégories (avec sous-catégories et première nécessité), secteurs, types de commerce, zones, unités de vente.
- Comptes de la direction et des agents, paramètres du marché, exports pour Excel (marchands, commandes, ventes), journal des actions.

## Ce qu'apporte le lot 2

**Assistant budget (BUD-01 à BUD-07)**
- Le client indique son budget et un plat (« riz sauce tomate avec 1 000 F ») ou un produit (« charbon »). KIYèKOU compose un panier avec les marchandises disponibles au meilleur prix du jour, sans jamais dépasser le budget : d'abord le minimum de chaque ingrédient essentiel, puis les parts prévues par la fiche plat, puis les ingrédients facultatifs s'il reste de l'argent.
- Le client ajuste les quantités, change de vendeur, retire ou remet un article, avec le total et le reste du budget en direct. Ce qui reste est proposé (« Avec les 25 F qui restent »).
- Si le budget ne suffit pas pour l'essentiel, l'assistant le dit et donne le minimum, avec un bouton pour composer avec ce montant.
- Seuls les prix confirmés depuis moins de 14 jours sont utilisés (RG-17).

**Panier chez plusieurs marchands (CMD-14, RG-07)**
- Depuis l'assistant ou la page de commande d'un marchand (« Mettre dans mon panier »), le client remplit un panier chez plusieurs marchands. À la validation, chaque marchand reçoit sa propre commande, et le client garde un seul ticket : un QR code et un code `KYK-` pour tout retirer.
- Chez chaque marchand, le scan du QR code du panier ouvre directement la commande de ce marchand.
- Le ticket de panier montre l'avancement de chaque commande ; le client peut annuler une commande sans toucher aux autres.

**Recherche (REC-07, REC-08)**
- Synonymes gérés par la direction, dans les deux sens : « cacahuète » trouve l'arachide, « fufu » le foufou.
- Suggestions pendant la frappe (produits, rayons) et recherches fréquentes quand le champ est vide.
- Filtre « Présent aujourd'hui » (ACC-08), d'après les jours de présence déclarés par le marchand.

**Espace marchand (MAR-06 à MAR-08)**
- Visibilité de la vitrine : vues de la vitrine et apparitions dans les recherches, par jour et par semaine.
- Meilleures ventes de la semaine et des 30 derniers jours.
- Alerte de stock bas, avec un seuil par marchandise.
- Historique des ventes sur une période au choix, export pour Excel.
- Prix « à confirmer » (VIT-08, RG-19) : un prix inchangé depuis 14 jours est signalé au client et sort de l'assistant. Enregistrer la page « Mes marchandises » confirme tous les prix pour 14 jours.
- Carte A6 à imprimer avec le QR code de la vitrine (INS-09), à afficher sur le point de vente.
- Signaler un client à la direction depuis une commande (client jamais venu, faux numéro, comportement).

**Agent recenseur**
- Avant d'inscrire un marchand, KIYèKOU signale les fiches qui se ressemblent dans la même zone (INS-08) ; l'agent confirme qu'il s'agit bien d'une autre personne.
- Carte à imprimer juste après l'inscription.

**Direction du marché (DIR-10, DIR-11)**
- Fiches plats : ingrédients, mot cherché dans les marchandises, essentiel ou facultatif, part du budget, quantité minimale, avec un essai aux prix du jour et le budget minimum de chaque plat. Cinq plats sont fournis.
- Dictionnaire des synonymes, avec un essai.
- Signalements des marchands, numéros bloqués (un numéro bloqué ne peut plus commander).
- Doublons possibles sur les inscriptions à valider et sur chaque fiche.
- Journal des SMS, avec le nombre de SMS du mois.
- Nouveaux paramètres : délai des prix « à confirmer », alerte avant l'expiration d'une commande, SMS envoyés par événement.

**SMS (INS-10, CMD-15)**
- Nouvelle commande (au marchand), commande prête (au client), commande annulée (à l'autre partie), commande proche de l'expiration (aux deux), décision sur une fiche marchand, identifiants de connexion, marchand suspendu (à ses clients en cours).
- Par défaut, les SMS sont seulement préparés et rangés dans le journal (Direction › SMS), sans aucun coût. Le branchement d'un fournisseur se fait dans `.env` (voir plus bas).
- Les textes sont convertis dans l'alphabet des SMS pour tenir en 160 caractères ; les codes secrets partent dans le SMS mais sont masqués dans le journal.

## Installer sous Laragon

Prérequis : Laragon avec PHP 8.3 ou plus (extensions `pdo_mysql`, `mbstring`, `gd`, `fileinfo` activées) et MySQL ou MariaDB.

1. Décompressez l'archive dans `C:\laragon\www` : elle contient le dossier `kiyekou`. Vérifiez que `C:\laragon\www\kiyekou\artisan` existe (et non `C:\laragon\www\kiyekou\kiyekou\artisan`).
2. Ouvrez le terminal de Laragon dans ce dossier et installez les dépendances PHP :
   ```
   composer install
   ```
   Sans connexion internet, copiez le dossier `vendor` de votre projet `kiyekou-deps` dans `C:\laragon\www\kiyekou`, puis lancez `composer dump-autoload`. Le lot 2 n'ajoute aucune dépendance : le même dossier `vendor` convient.
3. Créez le fichier de configuration et sa clé :
   ```
   copy .env.example .env
   php artisan key:generate
   ```
4. Créez la base `kiyekou`, dans HeidiSQL (bouton « Database » de Laragon) ou dans le terminal :
   ```
   mysql -u root -e "CREATE DATABASE kiyekou CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
   ```
   Les accès par défaut de Laragon (`root`, sans mot de passe) sont déjà dans `.env`.
5. Créez les tables, les données de démonstration et le lien vers les photos :
   ```
   php artisan migrate --seed
   php artisan storage:link
   ```
6. Activez le SSL de Laragon (Menu › Apache › SSL › Enabled), puis cliquez sur « Reload ». Ouvrez **https://kiyekou.test**.

Les fichiers compilés du front (`public/build`) sont fournis : Node.js n'est pas nécessaire pour faire tourner le site.

Si la page d'accueil de Laravel s'affiche à la place de KIYèKOU, Laragon sert un autre projet que KIYèKOU : souvent celui de `kiyekou-deps`, ou un dossier `kiyekou` rangé dans un autre dossier `kiyekou`. Repartez d'un dossier `C:\laragon\www\kiyekou` vide, décompressez l'archive comme à l'étape 1, puis copiez seulement le dossier `vendor` de `kiyekou-deps`.

## Passer du lot 1 au lot 2

1. Copiez le contenu du dossier `kiyekou` de l'archive par-dessus `C:\laragon\www\kiyekou`, en gardant votre `vendor` et votre `.env`.
2. Ajoutez à votre `.env` les lignes `SMS_` de `.env.example` (facultatif : sans elles, les SMS restent dans le journal).
3. Dans le terminal de Laragon :
   ```
   composer dump-autoload
   php artisan optimize:clear
   ```
4. Mettez la base à jour :
   - si elle ne contient que la démonstration, le plus simple est de tout recréer (les données sont effacées) :
     ```
     php artisan migrate:fresh --seed
     ```
   - si elle contient de vraies données, ajoutez seulement les nouvelles tables et les fiches de départ :
     ```
     php artisan migrate
     php artisan db:seed --class=PlatSeeder
     php artisan db:seed --class=SynonymeSeeder
     ```

## Tâches planifiées

Deux tâches tournent toutes les 10 minutes : l'alerte avant l'expiration d'une commande (notification et SMS au marchand et au client) et le passage à « Expirée » des commandes non retirées dans le délai. Pendant les essais, laissez tourner dans un terminal :
```
php artisan schedule:work
```
Sur un serveur, programmez `php artisan schedule:run` chaque minute (cron sous Linux, Planificateur de tâches sous Windows).

## Brancher un fournisseur de SMS

Le choix du fournisseur reste à faire avec la direction (question 9 du cahier des charges). KIYèKOU parle à la plupart des agrégateurs par une requête web simple, réglée dans `.env` :
```
SMS_PILOTE=http
SMS_EXPEDITEUR=KIYEKOU
SMS_HTTP_URL=https://adresse-donnee-par-le-fournisseur
SMS_HTTP_JETON=votre-cle
```
Selon la documentation du fournisseur, ajustez la forme de la requête (`SMS_HTTP_FORMAT` : json, form ou query), l'en-tête de la clé, le nom des champs (numéro, message, expéditeur), la forme du numéro (`+228`, `228`, `00228` ou les 8 chiffres) et d'éventuels champs fixes : toutes les variables sont décrites dans `.env.example`. Le nom d'expéditeur doit en général être enregistré auprès du fournisseur.

Après `php artisan config:clear`, envoyez un SMS d'essai depuis Direction › SMS : le journal indique « Envoyé » ou « Échec », avec la réponse du fournisseur en cas d'échec. Un SMS qui échoue n'empêche jamais l'action (la commande est passée, la fiche validée…) ; il apparaît « Échec » dans le journal. Dans Paramètres du marché, la direction choisit les événements qui envoient un SMS.

### Tester avec un téléphone

Le scanner de QR code et le GPS du téléphone ne fonctionnent qu'en **https**. Pour essayer depuis un téléphone, utilisez le partage de Laragon (Menu › www › Share, via ngrok) qui donne une adresse en https, ou un hébergement de test avec certificat. En http, le marchand peut toujours saisir le code de la commande, et l'emplacement peut être placé à la main sur la carte.

Mettez dans `APP_URL` l'adresse par laquelle le site est ouvert : elle sert aussi dans les liens des SMS.

## Comptes de démonstration

Code secret pour tous : **123456**. On se connecte avec le numéro de téléphone, avec ou sans espaces ni +228.

| Profil | Téléphone | Nom |
|---|---|---|
| Direction du marché | 90 00 00 01 | Rachida BAWA |
| Agent recenseur | 90 00 00 02 | Kodjo ABALO |
| Client | 92 00 00 01 | Kossi AMEGAN |
| Marchands | 91 00 00 01 à 91 00 00 14 | Étal Ama (01), Chez Fati (02), Boutique Abla (03), Poissonnerie Komlan (04)… |

Dans les marchands, Fruits Akossiwa (91 00 00 13) attend la validation de son inscription, et Ignames Adjo (91 00 00 14) celle de son nouvel emplacement.

Commandes prêtes à essayer :
- `KYK-AMA234` chez Ama : nouvelle, avec une ligne libre à chiffrer.
- `KYK-AMA567` chez Ama : prête, à scanner puis remettre.
- `KYK-ABL789` chez Abla : en préparation.
- `KYK-PAN234` : panier de Yawo SODJI chez 4 marchands (prête chez Ama, en préparation chez Abla, nouvelle chez Fati et Komlan), un seul QR code.
- `KYK-FAT345` chez Fati : proche de l'expiration.

Autres situations du lot 2 : prix « à confirmer » chez Pagnes Essi (07), Kom Électronique (09) et Kodjo Couture (12) ; stock bas de lait en poudre chez Boutique Abla (03) ; un signalement à traiter sur le 93 33 44 55 ; le 96 00 11 22 bloqué ; quelques SMS dans le journal.

Un parcours complet du lot 1 :
1. Sans compte, cherchez « riz », commandez chez Étal Ama en ajoutant « piment sec » dans la liste libre. Gardez la page du ticket ouverte.
2. Connectez-vous avec le 91 00 00 01 (Ama) : acceptez la commande, fixez le prix du piment, marquez-la prête.
3. Ouvrez le scanner et scannez le QR code du ticket (ou saisissez le code), puis « Remettre au client ». La page du client affiche « Livrée ».
4. Connectez-vous avec le 90 00 00 01 (direction) : validez Fruits Akossiwa, regardez le tableau de bord, exportez les ventes.

Le parcours de l'assistant (lot 2) :
1. Sans compte, touchez « Budget » en bas de l'écran : 1 000 F, riz sauce tomate. Le panier proposé coûte 975 F chez 4 marchands, il reste 25 F.
2. Retirez le poisson fumé (875 F, 3 marchands), puis « Commander ce panier ». Donnez un nom et un numéro : vous obtenez un seul ticket de panier.
3. Connectez-vous avec le 91 00 00 03 (Abla) : la commande est arrivée ; scannez le QR code du panier (ou saisissez son code), KIYèKOU ouvre la commande d'Abla.
4. Côté direction, ouvrez Fiches plats, Synonymes (essayez « cacahuète »), Signalements et SMS.

## Mise en service réelle

Pour un vrai marché, n'installez pas les données de démonstration :
```
php artisan migrate --force
php artisan db:seed --class=ReferentielSeeder
php artisan kiyekou:creer-direction
```
La première commande crée les tables, la deuxième les listes de base (catégories, secteurs, types, zones, unités), les cinq fiches plats et les synonymes de départ, modifiables ensuite par la direction. La troisième crée le premier compte de la direction. Connectez-vous ensuite et renseignez **Paramètres du marché** : nom, ville, position sur la carte, photo, jours et horaires, contact, délais et SMS.

Dans `.env` : `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://…`. Puis :
```
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

## Tests automatisés

```
php artisan test
```
66 tests couvrent le parcours de commande jusqu'à la remise, le scan, les règles de commande, l'inscription et le recensement, la recherche, les droits de chaque profil, et pour le lot 2 : l'assistant budget (dont l'exemple des 1 000 F du cahier des charges), le panier chez plusieurs marchands et son QR code unique, les SMS et leur journal, les synonymes et suggestions, les prix à confirmer, les doublons, les signalements et numéros bloqués, et l'affichage de chaque écran. Ils utilisent SQLite en mémoire : activez l'extension `pdo_sqlite` de PHP si Laragon la signale manquante.

## Modifier le front

Les styles (couleurs indigo de teinture et jaune maïs) sont dans `resources/css/app.css`, les scripts dans `resources/js`. Après une modification :
```
npm install
npm run build
```
(`npm run dev` pendant le travail pour voir les changements tout de suite.)

## Où trouver quoi

- `routes/web.php` : toutes les adresses, par profil. `routes/console.php` : les tâches planifiées.
- `app/Models` : marché, marchands, marchandises, commandes, paniers, ventes, plats, synonymes, signalements, SMS, listes de classement.
- `app/Http/Controllers` : `Marchand`, `Agent`, `Direction`, et les pages publiques (`AssistantController`, `PanierController`…).
- `app/Services` :
  - `AssistantBudget.php` : le calcul du panier selon le budget ;
  - `Catalogue.php` : la recherche avec synonymes ;
  - `PriseDeCommande.php` : les règles communes à la commande simple et au panier ;
  - `Sms.php` et `MessagesSms.php` : l'envoi et le texte des SMS ;
  - `Doublons.php` : les fiches qui se ressemblent ;
  - `MarchandFormulaire.php` : la fiche marchand, commune à l'inscription, à l'agent et à la direction.
- `app/Support` : recherche sans accents, téléphones, codes de commande, QR code, panier en session, photos, exports, typographie.
- `app/Http/Middleware/EspacesInsecables.php` : espaces insécables de la typographie française (avant « : », « ? »…) sur toutes les pages.
- `resources/views` : les écrans Blade.
- `database/seeders` : listes de base, fiches plats, synonymes et données de démonstration.

## Choix retenus

Ce sont les propositions par défaut de la section 19 du cahier des charges, modifiables :
- Les auto-inscriptions sont validées par la direction ; les inscriptions faites par un agent sont visibles tout de suite.
- Tous les marchands ont une page de marchandises ; la quantité en stock n'est demandée qu'aux boutiques et magasins.
- Connexion par numéro de téléphone et code secret à 6 chiffres ; le compte client est facultatif.
- Retrait sous 48 h, 3 commandes en cours au plus par numéro, paiement au retrait.
- Un seul marché, avec une base déjà prête pour plusieurs.

Et pour le lot 2 :
- Un panier chez plusieurs marchands compte pour un seul achat en cours dans la limite de 3 par numéro (RG-15).
- Un prix est « à confirmer » après 14 jours sans changement ; enregistrer la page « Mes marchandises » confirme tous les prix affichés.
- Les SMS restent en mode journal tant que le fournisseur n'est pas choisi ; l'alerte avant expiration part 6 h avant la fin du délai.
- « Présent aujourd'hui » se fonde sur les jours de présence de la fiche du marchand.

Prochain lot prévu (lot 3) : le paiement par mobile money (Mixx by Yas, Flooz).
