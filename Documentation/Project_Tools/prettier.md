# Prettier

Prettier uniformise le formatage. La configuration se trouve dans `.prettierrc.json` à la racine. Le projet utilise quatre espaces pour l’indentation et des guillemets simples en JavaScript.

## Utilisation

```bash
npm run format:check
```

Cette commande vérifie le CSS et le JavaScript dans `public/`, ainsi que `package.json`.

Si des fichiers sont signalés, applique le formatage et vérifie les changements :

```bash
npm run format
git diff
npm run format:check
```

Les vues Twig en `.php` sont hors du périmètre de ces scripts.