# KIYèKOU — plateforme de gestion de marché (lot 1)

Application Laravel 13 (PHP 8.3 ou plus) prévue pour Laragon et MySQL. Elle présente le marché et ce qu'on y vend, recense les revendeuses et revendeurs par catégorie, secteur et type, et gère les commandes avec QR code jusqu'au retrait chez le marchand.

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

## Installer sous Laragon

Prérequis : Laragon avec PHP 8.3 ou plus (extensions `pdo_mysql`, `mbstring`, `gd`, `fileinfo` activées) et MySQL ou MariaDB.

1. Décompressez le dossier dans `C:\laragon\www\kiyekou`.
2. Ouvrez le terminal de Laragon dans ce dossier et installez les dépendances PHP :
   ```
   composer install
   ```
   Sans connexion internet, copiez le dossier `vendor` de votre projet `kiyekou-deps` dans `C:\laragon\www\kiyekou`, puis lancez `composer dump-autoload`.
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

### Expiration des commandes

Une tâche planifiée passe à « Expirée » les commandes non retirées dans le délai. Pendant les essais, laissez tourner dans un terminal :
```
php artisan schedule:work
```
Sur un serveur, programmez `php artisan schedule:run` chaque minute (cron sous Linux, Planificateur de tâches sous Windows).

### Tester avec un téléphone

Le scanner de QR code et le GPS du téléphone ne fonctionnent qu'en **https**. Pour essayer depuis un téléphone, utilisez le partage de Laragon (Menu › www › Share, via ngrok) qui donne une adresse en https, ou un hébergement de test avec certificat. En http, le marchand peut toujours saisir le code de la commande, et l'emplacement peut être placé à la main sur la carte.

Mettez dans `APP_URL` l'adresse par laquelle le site est ouvert.

## Comptes de démonstration

Code secret pour tous : **123456**. On se connecte avec le numéro de téléphone, avec ou sans espaces ni +228.

| Profil | Téléphone | Nom |
|---|---|---|
| Direction du marché | 90 00 00 01 | Rachida BAWA |
| Agent recenseur | 90 00 00 02 | Kodjo ABALO |
| Client | 92 00 00 01 | Kossi AMEGAN |
| Marchands | 91 00 00 01 à 91 00 00 14 | Étal Ama (01), Chez Fati (02), Boutique Abla (03)… |

Dans les marchands, Fruits Akossiwa (91 00 00 13) attend la validation de son inscription, et Ignames Adjo (91 00 00 14) celle de son nouvel emplacement.

Commandes prêtes à essayer :
- `KYK-AMA234` chez Ama : nouvelle, avec une ligne libre à chiffrer.
- `KYK-AMA567` chez Ama : prête, à scanner puis remettre.
- `KYK-ABL789` chez Abla : en préparation.

Un parcours complet :
1. Sans compte, cherchez « riz », commandez chez Étal Ama en ajoutant « piment sec » dans la liste libre. Gardez la page du ticket ouverte.
2. Connectez-vous avec le 91 00 00 01 (Ama) : acceptez la commande, fixez le prix du piment, marquez-la prête.
3. Ouvrez le scanner et scannez le QR code du ticket (ou saisissez le code), puis « Remettre au client ». La page du client affiche « Livrée ».
4. Connectez-vous avec le 90 00 00 01 (direction) : validez Fruits Akossiwa, regardez le tableau de bord, exportez les ventes.

## Mise en service réelle

Pour un vrai marché, n'installez pas les données de démonstration :
```
php artisan migrate --force
php artisan db:seed --class=ReferentielSeeder
php artisan kiyekou:creer-direction
```
La première commande crée les tables, la deuxième les listes de base (catégories, secteurs, types, zones, unités), modifiables ensuite par la direction. La troisième crée le premier compte de la direction. Connectez-vous ensuite et renseignez **Paramètres du marché** : nom, ville, position sur la carte, photo, jours et horaires, contact, délai de retrait.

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
19 tests couvrent le parcours de commande jusqu'à la remise, le scan, les règles de commande (3 commandes ouvertes, expiration, annulation), l'inscription et sa validation, le recensement par un agent, la recherche, la connexion et les droits de chaque profil, et l'affichage de chaque écran. Ils utilisent SQLite en mémoire : activez l'extension `pdo_sqlite` de PHP si Laragon la signale manquante.

## Modifier le front

Les styles (couleurs indigo de teinture et jaune maïs) sont dans `resources/css/app.css`, les scripts dans `resources/js`. Après une modification :
```
npm install
npm run build
```
(`npm run dev` pendant le travail pour voir les changements tout de suite.)

## Où trouver quoi

- `routes/web.php` : toutes les adresses, par profil.
- `app/Models` : marché, marchands, marchandises, commandes, ventes, listes de classement.
- `app/Http/Controllers` : `Marchand`, `Agent`, `Direction`, et les pages publiques.
- `app/Services/MarchandFormulaire.php` : la fiche marchand, commune à l'inscription, à l'agent et à la direction.
- `app/Support` : recherche sans accents, téléphones, codes de commande, QR code, photos, exports.
- `resources/views` : les écrans Blade.
- `database/seeders` : listes de base et données de démonstration.

## Choix retenus pour ce lot

Ce sont les propositions par défaut de la section 19 du cahier des charges, modifiables :
- Les auto-inscriptions sont validées par la direction ; les inscriptions faites par un agent sont visibles tout de suite.
- Tous les marchands ont une page de marchandises ; la quantité en stock n'est demandée qu'aux boutiques et magasins.
- Connexion par numéro de téléphone et code secret à 6 chiffres ; le compte client est facultatif.
- Retrait sous 48 h, 3 commandes en cours au plus par numéro, paiement au retrait.
- Notifications dans l'application et liens WhatsApp ; pas de SMS dans ce lot.
- Un seul marché, avec une base déjà prête pour plusieurs.

Prochain lot prévu : l'assistant budget (« J'ai 1 000 F, je veux préparer du riz »).
