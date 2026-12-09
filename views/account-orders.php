{{ include('layouts/header.php', { title: 'Mes commandes' }) }}
<section class="account-orders" aria-labelledby="orders-title">
    <a href="{{ base }}/mon-profil" class="btn btn-outline">← Retour à mon profil</a>
    <header class="account-orders__heading">
        <h1 id="orders-title">Mes commandes</h1>
        <p>Retrouvez vos moments gourmands et les détails de vos commandes.</p>
        <p class="account-orders__count">{{ orders|length }} commande{% if orders|length != 1 %}s{% endif %}</p>
    </header>
    <div class="account-orders__grid">
        {% for order in orders %}
        <article class="account-orders__card">
            <div class="account-orders__row">
                <h2>{{ order.shop_name }}</h2>
                <span class="account-orders__price">{{ order.total_amount|number_format(2, ',', ' ') }} $</span>
            </div>
            <p>{{ order.order_number }} · <time datetime="{{ order.created_at|date('Y-m-d\\TH:i:s', 'UTC') }}Z">{{ order.created_at|date('d/m/Y', 'UTC') }}</time></p>
            <div class="account-orders__statuses">{% include 'components/order-status.php' with {order: order} only %}</div>
            <a class="btn btn-primary" href="{{ base }}/account/orders/{{ order.id }}">Voir le détail <span aria-hidden="true">→</span></a>
        </article>
        {% else %}
        <div class="account-orders__empty">
            <h2>Pas encore de commande</h2>
            <p>Votre historique apparaîtra ici lorsque vous aurez des commandes.</p>
            <a href="{{ base }}/" class="btn btn-primary">Découvrir les crèmeries</a>
        </div>
        {% endfor %}
    </div>
</section>
{{ include('layouts/footer.php') }}
