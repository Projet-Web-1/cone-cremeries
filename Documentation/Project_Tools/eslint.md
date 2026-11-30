# ESLint

ESLint repère des problèmes dans le JavaScript, par exemple une variable inutilisée ou un nom mal écrit.

## Configuration à terminer

Créer `eslint.config.mjs` à la racine avec les règles recommandées de `@eslint/js`. Déclarer les variables du navigateur avec `globals.browser` pour les scripts dans `public/js/`.

## Utilisation

Une fois la configuration créée et les premiers fichiers JS ajoutés :

```bash
npx eslint "public/js/**/*.js"
```

Le rapport indique le fichier, la ligne et la règle concernée. Pour appliquer les corrections automatiques disponibles :

```bash
npx eslint "public/js/**/*.js" --fix
git diff
```