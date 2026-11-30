# Stylelint

Stylelint vérifie le CSS, par exemple les propriétés inconnues et les déclarations en double.

## Configuration à terminer

Créer `stylelint.config.mjs` à la racine et y utiliser `stylelint-config-standard`.

## Utilisation

```bash
npx stylelint "public/css/**/*.css"
```

Pour appliquer les corrections automatiques disponibles :

```bash
npx stylelint "public/css/**/*.css" --fix
git diff
```

Utilise Prettier pour le formatage et Stylelint pour les règles du CSS.