[← Index de la documentation](../../Index.md)

# Ajouter une image qui suit le thème

## Image affichée avec `<img>` dans Twig

Place les deux variantes dans `public/assets/images/Nom-du-dossier/ton-image.svg ou .png`, puis indique leurs chemins dans la vue Twig. Les noms ci-dessous servent d’exemple.

```twig
<img
    src="{{ asset }}/assets/images/illustration-claire.svg"
    data-theme-src-light="{{ asset }}/assets/images/illustration-claire.svg"
    data-theme-src-dark="{{ asset }}/assets/images/illustration-sombre.svg"
    alt=""
>
```

- `src` indique l’image affichée au chargement. Utilise la version claire.
- Les deux attributs `data-theme-src-*` indiquent les variantes que `theme.js`
  utilisera selon le thème affiché, même en mode Système.
- Renseigne `alt` si l’image transmet une information. Garde `alt=""` si elle
  est purement décorative.

Les logos de l’en-tête et du pied de page suivent la même convention.

## Vague définie dans le CSS

Pour une vague qui utilise `mask-image`, indique le SVG sombre dans la
feuille du composant, après la règle de base.

```css
[data-theme='dark'] .header-wave {
    mask-image: url('../../assets/formes/Header-Footer/Dark_vague-entete.svg');
}
```

Le chemin part du fichier CSS. Le SVG donne la forme de la vague et
`var(--color-secondary)` lui donne sa couleur.

## Vérifier

Passe de Clair à Sombre, puis recharge la page. Vérifie que la bonne
variante s’affiche après le rechargement. Si une image disparaît, vérifie
le nom du fichier, son extension et ses majuscules.

---

[↑ Haut de la page](#ajouter-une-image-qui-suit-le-thème) · [← Index](../../Index.md)