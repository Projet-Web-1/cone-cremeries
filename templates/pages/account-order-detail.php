<section class="account-orders account-orders--receipt" aria-labelledby="order-title" data-async-root="receipt">
    <a href="{{ base }}/account/orders" class="btn btn-outline">← Mes commandes</a>

    <article class="order-receipt">
        <header class="order-receipt__header">
            <h1 id="order-title">Reçu de commande</h1>
            {% if order.status == 'pending' %}<p>Commande reçue. La crèmerie doit encore la confirmer.</p>{% endif %}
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
                        <time datetime="{{ order.pickup_datetime|date('c', 'UTC') }}">
                            {{ order.pickup_datetime|date('d/m/Y à H:i T', order.display_timezone) }}
                        </time>
                    </dd>
                </div>
                {% else %}
                <div><dt>Retrait</dt><dd>Dès que la commande est prête</dd></div>
                {% endif %}
                <div><dt>Paiement</dt><dd>Sur place</dd></div>
            </dl>

            <div class="account-orders__statuses">
                {% include 'components/order-status.php' with {order: order} only %}
            </div>
        </header>

        {% include 'components/order-detail-items.php' with {items: order.items} only %}

        <footer class="order-receipt__footer" aria-label="Montant de la commande">
            <dl class="order-receipt__amounts">
                <div class="order-receipt__total">
                    <dt>Total des articles (avant taxes)</dt>
                    <dd>{{ order.total_amount|number_format(2, ',', ' ') }} $</dd>
                </div>
            </dl>
        </footer>
    </article>
    {% if order.status in ['completed', 'cancelled'] %}
    <div class="catalog-add-panel">
        {% if reorderError %}<p role="alert">{{ reorderError }}</p>{% endif %}
        <p>Recrée le panier avec les produits et options encore disponibles, aux prix actuels. Aucune nouvelle commande avant confirmation.</p>
        <form method="post" action="{{ base }}/account/orders/{{ order.id }}/recommander">
            <input type="hidden" name="csrf_token" value="{{ csrfToken }}">
            <button type="submit" class="btn btn-primary">Commander à nouveau</button>
        </form>
    </div>
    {% endif %}
</section>