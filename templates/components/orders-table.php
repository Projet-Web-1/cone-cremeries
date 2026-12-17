{% if orders is not empty %}
<div class="account-orders__table-wrap">
    <table class="account-orders__table" aria-labelledby="orders-title">
        <thead>
            <tr>
                <th scope="col">Commande</th>
                <th scope="col">Date</th>
                <th scope="col">Statut</th>
                <th scope="col">Total</th>
                <th scope="col">Détails</th>
            </tr>
        </thead>
        <tbody>
            {% for order in orders %}
            <tr>
                <th scope="row">
                    {{ order.order_number }}
                    <small class="account-orders__shop">{{ order.shop_name }}</small>
                </th>
                <td>
                    <time datetime="{{ order.created_at|date('Y-m-d', 'UTC') }}">
                        {{ order.created_at|date('d/m/Y', 'UTC') }}
                    </time>
                </td>
                <td>
                    <div class="account-orders__statuses">
                        {% include 'components/order-status.php' with {order: order} only %}
                    </div>
                </td>
                <td class="account-orders__amount">
                    {{ order.total_amount|number_format(2, ',', ' ') }} $
                </td>
                <td>
                    <a href="{{ base }}/account/orders/{{ order.id }}"
                        class="btn btn-outline account-orders__detail-link"
                        aria-label="Voir le détail de la commande {{ order.order_number }}">
                        {{ order.status in ['completed', 'cancelled'] ? 'Détails / Recommander' : 'Voir les détails' }}
                    </a>
                </td>
            </tr>
            {% endfor %}
        </tbody>
    </table>
</div>
{% else %}
<div class="account-orders__empty">
    <h2>Pas encore de commande</h2>
    <p>Votre historique apparaîtra ici lorsque vous aurez des commandes.</p>
    <a href="{{ base }}/" class="btn btn-primary">Découvrir les crèmeries</a>
</div>
{% endif %}