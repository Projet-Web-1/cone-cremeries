# Cône

Cône est un projet du cours Projet Web 1 : un annuaire et une boutique de
crèmeries. L'application est prévue en PHP selon le modèle MVC, avec Twig
pour les vues et MySQL pour la base de données.

## Structure prévue

Cette initialisation prépare l'arrivée du template MVC fourni par l'équipe.
Les dossiers ci-dessous décrivent la structure prévue et ne sont pas encore
nécessairement présents.

- `controllers/` : contrôleurs qui traitent les requêtes et coordonnent les modèles et les vues.
- `models/` : modèles qui représentent et manipulent les données de l'application.
- `routes/` : définition des routes reliant les URL aux contrôleurs.
- `providers/` : services et configuration partagés par l'application.
- `views/` : gabarits Twig utilisés pour afficher les pages.
- `database/` : fichiers liés à la structure et à l'initialisation de la base MySQL.
- `public/assets/` : ressources statiques publiques, comme les images et les polices.
- `public/css/` : feuilles de style publiques.
- `public/js/` : scripts JavaScript publics.
- `vendor/` : dépendances PHP installées par Composer.
- `node_modules/` : dépendances JavaScript installées par npm.
- `.env` : configuration locale et données sensibles, notamment les accès à la base de données.

Le dossier [`Doc/`](Doc/Readme.md) est réservé à la documentation du projet.
Les dépendances et la configuration locale ne sont pas versionnées.
