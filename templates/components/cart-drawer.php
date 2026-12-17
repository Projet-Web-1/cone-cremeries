<dialog class="cart-drawer" id="cart-drawer" data-cart-drawer data-cart-url="{{ base }}/panier" aria-labelledby="cart-drawer-title">
    <header class="cart-drawer__header">
        <h2 id="cart-drawer-title">Mon panier</h2>
        <button type="button" class="btn btn-outline" data-cart-close autofocus aria-label="Fermer le panier">×</button>
    </header>
    <p class="cart-drawer__status" role="status" aria-live="polite" data-cart-status></p>
    <div class="cart-drawer__content" data-cart-content></div>
    <footer class="cart-drawer__footer">
        <button type="button" class="btn btn-outline" data-cart-retry hidden>Réessayer</button>
        <a href="{{ base }}/panier" class="btn btn-primary">Voir le panier et commander</a>
    </footer>
</dialog>
