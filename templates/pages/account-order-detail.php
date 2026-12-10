<section class="account-orders account-orders--receipt" aria-labelledby="order-title">
    <a href="{{ base }}/account/orders" class="btn btn-outline">← Mes commandes</a>

    <article class="order-receipt">
        <header class="order-receipt__header">
            <h1 id="order-title">Reçu de commande</h1>
            <p class="order-receipt__shop">{{ order.shop_name }}</p>

            <dl class="order-receipt__meta">
                <div>
                    <dt>Commande</dt>
                    <dd>{{ order.order_number }}</dd>
                </div>
                <div>
                    <dt>Date</dt>
                    <dd>
                        <time datetime="{{ order.created_at|date('c', 'UTC') }}">
                            {{ order.created_at|date('d/m/Y à H:i', 'UTC') }} UTC
                        </time>
                    </dd>
                </div>
                {% if order.pickup_at %}
                <div>
                    <dt>Retrait prévu</dt>
                    <dd>
                        <time datetime="{{ order.pickup_at|date('c', 'UTC') }}">
                            {{ order.pickup_at|date('d/m/Y à H:i', 'UTC') }} UTC
                        </time>
                    </dd>
                </div>
                {% endif %}
            </dl>

            <div class="account-orders__statuses">
                {% include 'components/order-status.php' with {order: order} only %}
            </div>
        </header>

        {% include 'components/order-detail-items.php' with {items: order.items} only %}

        <footer class="order-receipt__footer" aria-label="Montant de la commande">
            <dl class="order-receipt__amounts">
                <div class="order-receipt__total">
                    <dt>Total des articles</dt>
                    <dd>{{ order.total_amount|number_format(2, ',', ' ') }} $</dd>
                </div>
            </dl>
        </footer>
    </article>
</section>