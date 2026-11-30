# Twig

Twig génère le HTML à partir des vues dans `views/`. Dans Cône, `providers/View.php` charge les vues avec l’extension `.php`. Par exemple, `View::render('home')` charge `views/home.php`.

## Passer une donnée à une vue

Dans le contrôleur :

```php
View::render('home', [
    'message' => 'Découvrez les crèmeries près de chez vous.',
]);
```

Dans `views/home.php` :

```twig
{{ include('layouts/header.php', { title: 'Accueil' }) }}

<h1>Cône</h1>
<p>{{ message }}</p>

{{ include('layouts/footer.php') }}
```

- `{{ variable }}` affiche une valeur.
- `{% if ... %}` permet d’afficher un bloc selon une condition.
- `{% for ... %}` permet de parcourir une liste, par exemple des crèmeries.
- `include()` réutilise un gabarit comme l’en-tête ou le pied de page.

## Utiliser un lien ou un fichier public

```twig
<a href="{{ base }}/">Accueil</a>
<link rel="stylesheet" href="{{ asset }}/css/style.css">
```

`base` sert aux liens du site et `asset` aux fichiers publics. Ces variables sont fournies par `View.php`.

Pour ajouter une page, relie une route à un contrôleur, puis appelle `View::render()` depuis ce contrôleur. Garde les requêtes SQL dans les modèles et l’affichage HTML dans les vues.