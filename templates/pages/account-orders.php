<section class="account-orders" aria-labelledby="orders-title">
    <a href="{{ base }}/mon-profil" class="purchase-back">← Retour à mon profil</a>
    <header class="account-orders__heading">
        <h1 id="orders-title">Mes commandes</h1>
        <p class="account-orders__count">{{ orders|length }} commande{% if orders|length != 1 %}s{% endif %}</p>
    </header>
    {% include 'components/orders-table.php' with {
    orders: orders,
    base: base
} only %}
    {% include 'components/cart-removed.php' %}
</section>