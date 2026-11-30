# Vitest

Vitest sert à tester des fonctions JavaScript, par exemple une fonction qui transforme les filtres de recherche en paramètres d’URL.

## Utilisation

Place les tests dans `tests/`, avec des noms comme `filtres.test.mjs`. Importe `describe`, `it` et `expect` depuis `vitest` dans tes fichiers de test.

Lancer les tests une fois :

```bash
npx vitest run
```

Relancer les tests automatiquement pendant le travail :

```bash
npx vitest watch
```

Quand le premier test sera ajouté, remplace la commande temporaire de `test` dans `package.json` par `"test": "vitest run"`. Tu pourras alors lancer la suite avec `npm test`.