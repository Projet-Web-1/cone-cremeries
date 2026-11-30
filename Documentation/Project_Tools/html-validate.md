# HTML Validate

HTML Validate vérifie le HTML final envoyé au navigateur. Pour une vue Twig, valide la réponse produite par PHP afin d’inclure le gabarit et les données de la page.

## Utilisation

Démarre le serveur PHP :

```bash
php -S localhost:8000 router.php
```

Dans un deuxième terminal, valide l’accueil :

```bash
(
    set -o pipefail
    curl -fsS http://localhost:8000/ |
        npx html-validate --stdin --stdin-filename accueil.html
)
```

Si le rapport indique une erreur dans `accueil.html`, corrige la vue Twig ou le gabarit qui génère ce HTML, puis relance la commande.

Pour personnaliser les règles, ajoute `.htmlvalidate.json` à la racine et pars du préréglage `html-validate:recommended`.