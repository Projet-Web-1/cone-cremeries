# Installer Cône en local

Ce guide est destiné à une personne qui rejoint le projet et veut lancer le site sur son ordinateur.

## 1. Vérifier les outils requis

Il faut avoir accès au dépôt GitHub et disposer de Git, PHP, Composer, Node.js et npm. Sous Windows, utilise le même terminal WSL pour le clonage, l’installation et le lancement.

```bash
git --version
php -v
composer --version
node -v
npm -v
```

Le `composer.lock` actuel exige PHP 8.1 ou plus. Pour Node.js, utilise la version convenue par l’équipe avec les outils du projet.

## 2. Cloner le dépôt et installer les dépendances

```bash
git clone https://github.com/Projet-Web-1/cone-cremeries.git
cd cone-cremeries
composer install
npm ci
```

Composer installe Twig dans `vendor/`. npm installe les outils JavaScript dans `node_modules/`.

## 3. Démarrer le site

Depuis la racine du dépôt :

```bash
php -S localhost:8000 router.php
```

Ouvre l’[accueil](http://localhost:8000/) et une [page inexistante](http://localhost:8000/page-inexistante). L’accueil doit afficher Cône et la page inexistante doit afficher la vue 404.

## 4. Vérifier les outils de développement

```bash
npm run format:check
```

Consulte la [table des matières](README.md) pour les commandes des autres outils et les réglages à appliquer.

## 5. Configurer MySQL quand les fonctionnalités en ont besoin

L’accueil de base et la 404 peuvent être testés avant la configuration MySQL. Pour les fonctionnalités liées aux données, crée ta base locale, importe les scripts SQL fournis par l’équipe dans `database/` et renseigne ta connexion dans `config.local.php`. Si `config.local.example.php` est fourni, utilise-le comme modèle.

`config.local.php` contient les paramètres propres à ton ordinateur et reste dans ta copie locale.