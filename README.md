# Cône

Cône est un projet du cours Projet Web 1 : un annuaire et une boutique de
crèmeries. L'application est développée en PHP selon le modèle MVC, avec Twig
pour les vues et MySQL pour la base de données.

## Structure du projet

- `controllers/` : contrôleurs qui traitent les requêtes et coordonnent les modèles et les vues.
- `models/` : modèles qui représentent et manipulent les données de l'application.
- `routes/` : définition des routes reliant les URL aux contrôleurs.
- `providers/` : services et configuration partagés par l'application.
- `views/` : points d’entrée du rendu des pages.
- `templates/` : gabarits Twig, mises en page et composants réutilisables.
- `database/` : fichiers liés à la structure et à l'initialisation de la base MySQL.
- `public/assets/` : ressources statiques publiques, comme les images et les polices.
- `public/css/` : feuilles de style publiques.
- `public/js/` : scripts JavaScript publics.
- `vendor/` : dépendances PHP installées par Composer.
- `node_modules/` : dépendances JavaScript installées par npm.
- `.env` : configuration locale et données sensibles, notamment les accès à la base de données.

Le dossier [`Doc/`](Doc/Readme.md) est réservé à la documentation du projet.
Les dépendances et la configuration locale ne sont pas versionnées.

## Configuration de la base de données

### Prérequis

- PHP 8.1 ou supérieur
- MySQL compatible avec le schéma du projet
- Composer
- Extensions PHP PDO et pdo_mysql
- Extensions GD et Fileinfo pour le téléversement des avatars

### Installation des dépendances

```bash
composer install
```

### Configuration locale

1. Créer la base de données à partir du script `database/schema.sql`.
2. Copier le fichier `config.example.php`.
3. Renommer la copie en `config.local.php`.
4. Modifier les paramètres de connexion selon votre environnement MySQL.
5. Sur une base neuve, importer `database/seed.sql` (données fictives).

Pour une base existante : vérifier `SHOW COLUMNS FROM shop_images LIKE 'alt_text';`. Si la colonne est absente, exécuter `database/seedAdd.sql` une seule fois, après sauvegarde. Ne pas rejouer le schéma complet ni le seed sur une base déjà peuplée.

```php
<?php

return [
    'dsn' => 'mysql:host=localhost;port=3306;dbname=cone;charset=utf8mb4',
    'username' => 'YOUR_USERNAME',
    'password' => 'YOUR_PASSWORD',
];
```

La connexion à la base de données est centralisée dans la classe `models/CRUD.php`. Les modèles héritent de cette classe pour accéder à MySQL.

### Sécurité

Le fichier `config.local.php` est exclu du dépôt Git afin de protéger les identifiants de connexion.

Chaque environnement dispose de sa propre configuration. Les identifiants locaux et ceux de WebDev ne doivent jamais être ajoutés au dépôt GitHub.

### Démarrage du projet en local

```bash
php -S localhost:8002 router.php
```

L'application est accessible à l'adresse http://localhost:8002.

## API des villes

`POST /api/cities`

Retourne les villes associées à une province, triées par nom.

**Paramètre POST :** `province_id` (entier positif).

**Format d'envoi :** application/x-www-form-urlencoded.

**Exemple de réponse :**

```json
[
    {"id": 1, "name": "Montréal"},
    {"id": 3, "name": "Laval"}
]
```

**Codes HTTP :**

- 200 : succès.
- 400 : identifiant invalide ou manquant.
- 404 : province inexistante.
- 500 : erreur interne.

Les données sont récupérées avec le modèle City et une requête SQL préparée. Le contrôleur CityController valide la demande et retourne une réponse JSON.

## API de recherche des crèmeries

`GET /api/stores`

Retourne les crèmeries correspondant aux critères de recherche.

### Paramètres facultatifs

| Paramètre | Description |
|---|---|
| q | Recherche par nom |
| province_id | Identifiant de la province |
| city_id | Identifiant de la ville |
| category_id | Identifiant de la catégorie |
| sort | name_asc, name, name_desc ou proximity |
| latitude, longitude | Requis uniquement avec sort=proximity (degrés décimaux, -90 à 90 et -180 à 180) |

### Format de réponse

```json
{
    "shops": []
}
```

La propriété shops contient les crèmeries correspondant aux critères. Avec `sort=proximity`, `distance_km` contient la distance à vol d’oiseau (arrondie à 0,1 km), ou `null` si les coordonnées du commerce manquent. Les éléments sans distance sont classés en dernier. Sans ce tri, `distance_km` vaut `null`. La position du navigateur est arrondie à trois décimales, envoyée seulement avec ce tri et conservée dans l’URL, pas en BDD. Un tableau vide indique qu'aucune crèmerie n'a été trouvée.

### Codes HTTP

- 200 : recherche réussie.
- 400 : paramètres invalides.
- 500 : erreur interne du serveur.

Cette API réutilise la méthode search() du modèle Shop, également utilisée par HomeController pour la recherche GET classique.

## Déploiement de démonstration (WebDev)

- Produit : https://cone.e2595926.webdevmaisonneuve.ca/ (HTTPS obligatoire pour la connexion).
- Dépôt : https://github.com/Projet-Web-1/cone-cremeries.

- Installer les dépendances PHP (`composer install --no-dev --optimize-autoloader`).
- Utiliser la base MySQL attribuée par l'hébergeur : adapter uniquement la copie d'import de schema.sql (CREATE DATABASE et USE selon les droits), puis importer seed.sql une seule fois sur une base vide. Pour une base existante, appliquer seulement les migrations nécessaires et utiliser un import de démonstration séparé après sauvegarde ; ne pas écraser de données réelles.
- Créer config.local.php hors Git, avec le DSN et les identifiants attribués. Ajouter la clé facultative `base` (par exemple `/cone` si le site est accessible à `/cone/`, ou `''` si le site est à la racine du domaine).
- Réserver les données et comptes fictifs au site de démonstration scolaire. Transmettre les identifiants de test uniquement par un canal privé ; ne pas publier de mots de passe ni réutiliser les identifiants d’un autre environnement.
- Vérifier les accès HTTP : `/database/schema.sql`, `/database/seed.sql`, `/config.local.php`, `/.git/config` et `/vendor/` doivent être refusés. Ne pas considérer le déploiement comme validé si ces fichiers sont accessibles.

## Sprint 2 : autorisations et validation du mot de passe

`Auth::requireUser(['customer'])` vérifie l'état actif et le rôle en BDD. Si le retour est null, le contrôleur doit s'arrêter. Pour une API, passer `true` en deuxième argument (401/403 JSON). `Auth::canManageShop($user, $ownerId)` vérifie la propriété (owner de la ressource ou admin). Utiliser l'identifiant du compte de session, jamais un identifiant de client fourni par le formulaire. L’accès à la gestion des crèmeries est contrôlé par les contrôleurs concernés ; les opérations d’administration globale restent réservées aux administrateurs.

`POST /api/account/password/validate` reçoit `password` et `csrf_token` (formulaire URL-encodé). Réponse 200 si valide, 422 si les critères ne sont pas satisfaits, 400 si le paramètre est invalide, 403 si CSRF ou transport non sécurisé. Les critères sont partagés avec l'inscription. Ne jamais journaliser les mots de passe. En production, HTTPS est obligatoire ; l'exception locale est réservée au loopback. Si un proxy TLS est utilisé, configurer HTTPS côté serveur, sans faire confiance à un en-tête client.

### Sprint 2 — historique des commandes

- `GET /account/orders` et `GET /account/orders/{id}` : client actif uniquement.
- Une commande étrangère ou inexistante renvoie 404. Les prix proviennent des instantanés historiques ; le total avant taxes est calculé avec les suppléments unitaires.
- Le fichier `database/seed.sql` contient les dix crèmeries, six comptes fictifs et trois commandes. L'importer une seule fois sur une base de démonstration sans données métier. Les identifiants de test sont transmis séparément, hors du dépôt.
- `php tests/sprint2-orders.php` valide les requêtes sur cette BDD ; tester ensuite les routes dans le navigateur avec chaque compte (visiteur, client, propriétaire).

### Sprint 2 — interactions publiques et menus

- Les favoris sont modifiés par POST (jeton CSRF) ; avec `Accept: application/json`, la réponse est `{"favorite":true}` ou `{"favorite":false}`. Sans JavaScript, le formulaire reste utilisable.
- `GET /api/stores` retourne aussi `is_owned`, `can_favorite` et `is_favorite` selon la session ; ces réponses ne doivent pas être mises en cache.
- Les avis sont envoyés avec Fetch, puis seule la section des avis est actualisée. Les restrictions restent vérifiées côté serveur.
- `/mes-cremeries/{id}/categories-menu` permet au propriétaire de gérer les catégories de son menu ; l'administration des catégories globales reste séparée. Une catégorie contenant des produits peut être masquée, mais pas supprimée.
- Les URL du devis `/login`, `/register`, `/logout`, `/account`, `/account/edit`, `/shops/create`, `/shops/owned`, `/shops/favorites`, `/shops/{id}/edit` et `/shops/{id}/delete` sont aussi prises en charge, sans supprimer les URL françaises existantes.

## Tests et données de livraison

```bash
php tests/sprint2-auth-unit.php
node tests/sprint2-profile-formats.mjs
php tests/sprint2-orders.php
```

Les deux premières suites ne nécessitent pas de base de données. La troisième requiert Composer, une configuration MySQL locale et les données du seed. Les avatars téléversés sont des fichiers d’exécution, non des ressources à versionner. Le dossier `public/uploads/avatars/` doit être accessible en écriture par PHP ; il est créé au besoin.

Le seed versionné contient dix crèmeries ; l’import de démonstration séparé préparé pour WebDev en contient onze. Les identifiants privés du site sont transmis au professeur séparément.

### Sprint 3 — horaires, retrait et administration

- Les propriétaires complètent les renseignements publics et les horaires dans « Horaires et coordonnées » depuis la modification de leur crèmerie. Les créneaux de retrait proposés respectent les horaires locaux et sont revérifiés à la confirmation.
- Le tri « Les plus proches » utilise, avec autorisation du navigateur, une position arrondie (3 décimales). Les coordonnées approximatives figurent dans les paramètres de recherche tant que ce tri est actif. Les distances sont à vol d'oiseau ; les crèmeries sans coordonnées restent en fin de liste.
- L'administration recherche et filtre les comptes et les crèmeries par pages de 25. Depuis un utilisateur propriétaire, le lien des établissements ouvre la liste filtrée par propriétaire.
- Dans les commandes reçues, le résumé comptabilise les commandes et les articles des commandes terminées payées sur place. Les montants sont avant taxes.
- Aucun changement de structure SQL n'est nécessaire par rapport à la base du Lot 3. Vérification unitaire : `php tests/sprint3-schedule-geo.php`.

### Sprint 3 — finalisation du panier

- Le panier reste accessible par `GET /panier` sans JavaScript. Avec JavaScript, le lien d'en-tête ouvre un panneau latéral alimenté par la même vue du panier. Les quantités et suppressions utilisent `POST /panier` avec CSRF, puis les articles et le compteur (nombre d'unités) sont actualisés.
- `GET /panier/{key}/modifier` permet de reconfigurer un article du panier de la session ; `POST /panier/{key}/modifier` vérifie de nouveau les options disponibles et la quantité. Les lignes identiques fusionnent. Une modification invalide ne détruit pas le panier.
- La confirmation de commande utilise Fetch avec protection contre les soumissions répétées ; le même formulaire fonctionne nativement sans JS et le reçu reste consultable par GET. La base demeure la source des prix, des options, des statuts et des autorisations.
- Sans JavaScript, les villes du profil restent sélectionnables par groupe de province. La compatibilité province/ville est vérifiée côté serveur.
- Une seule crèmerie par panier ; pas de remplacement automatique du panier sans décision du client. Le paiement reste sur place. La réactivation d'un compte désactivé reste une action administrative.
- Tests complémentaires : `node tests/sprint3-cart-drawer.mjs`, `node tests/sprint3-async-forms.mjs`, `php tests/sprint3-catalog-cart.php`. Aucune évolution du schéma SQL.

### Recette fonctionnelle — corrections après le lot 5

- Proximité : si la position exacte d'une crèmerie est enregistrée, elle est utilisée. Sinon, les villes répertoriées ont un centre approximatif (affichage « ≈ »). Il ne s'agit pas d'un géocodage des adresses et les villes non répertoriées restent visibles sans distance.
- Horaires : fuseau canadien prérempli selon la province, créneaux facultatifs supplémentaires, copie du lundi aux autres jours puis exceptions. Aucun GPS manuel.
- Administration : filtres et pagination Fetch, catégories de recherche distinctes des catégories de menu, identifiant URL généré à partir du nom si vide.
- Commandes : les commandes terminées/annulées peuvent être remises au panier aux prix en vigueur. Les options historiques sont rapprochées par nom et type ; une option disparue bloque la restauration. Les articles retirés avant confirmation sont conservés séparément en session (20 derniers articles).
- Confirmation du panier : dialogue HTML stylé, annulation sans requête POST. Le paiement reste sur place.

Vérifier en local :
```bash
php tests/sprint3-schedule-geo.php
php tests/sprint3-catalog-cart.php
node tests/sprint3-async-forms.mjs
node tests/sprint3-cart-drawer.mjs
```
