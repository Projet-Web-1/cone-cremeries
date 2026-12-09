{{ include('layouts/header.php', { title: 'Commande ' ~ order.order_number }) }}
<section class="account-orders" aria-labelledby="order-title">
    <a href="{{ base }}/account/orders" class="btn btn-outline">← Mes commandes</a>
    <header class="account-orders__heading">
        <p>{{ order.shop_name }}</p>
        <h1 id="order-title">Commande {{ order.order_number }}</h1>
        <p>Le {{ order.created_at|date('d/m/Y à H:i', 'UTC') }} (UTC)</p>
        <div class="account-orders__statuses">{% include 'components/order-status.php' with {order: order} only %}</div>
    </header>
    <div class="account-orders__detail">
        <section class="account-orders__card" aria-labelledby="order-items-title">
            <h2 id="order-items-title">Articles commandés</h2>
            {% for item in order.items %}
            <article class="account-orders__item">
                <div class="account-orders__row">
                    <h3>{{ item.product_name }}</h3>
                    <strong>{{ item.subtotal|number_format(2, ',', ' ') }} $</strong>
                </div>
                <p>{{ item.quantity }} × {{ item.unit_price|number_format(2, ',', ' ') }} $</p>
                {% if item.options is not empty %}
                <ul class="account-orders__options">
                    {% for option in item.options %}
                    <li>{{ option.option_name }} (+{{ option.price_delta|number_format(2, ',', ' ') }} $ / article)</li>
                    {% endfor %}
                </ul>
                {% endif %}
            </article>
            {% else %}
            <p>Aucun article enregistré.</p>
            {% endfor %}
        </section>
        <aside class="account-orders__card account-orders__summary" aria-labelledby="order-total-title">
            <h2 id="order-total-title">Récapitulatif</h2>
            <div class="account-orders__row"><span>Total avant taxes (CAD)</span><strong class="account-orders__price">{{ order.total_amount|number_format(2, ',', ' ') }} $</strong></div>
            <p>Paiement : {{ order.payment_status == 'paid' ? 'Payée' : 'Non payée' }}</p>
            {% if order.pickup_at %}<p>Retrait prévu : {{ order.pickup_at|date('d/m/Y à H:i', 'UTC') }} (UTC)</p>{% endif %}
            <p>Les prix affichés sont ceux enregistrés à la commande.</p>
        </aside>
    </div>
</section>
{{ include('layouts/footer.php') }}
