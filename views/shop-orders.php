{{ include('layouts/header.php', {title: 'Commandes reçues'}) }}
<section class="account-orders shop-received-orders" aria-labelledby="orders-title">
    <a href="{{ base }}{{ currentUser.role == 'admin' ? '/admin/cremeries' : '/mes-cremeries' }}" class="purchase-back">← Retour aux crèmeries</a>
    <header class="account-orders__heading">
        <h1 id="orders-title">Commandes reçues</h1>
        <p>{{ shop.name }}{% if shop.deleted_at %} — Archivée{% endif %}</p>
    </header>
    <div class="shop-received-orders__stats" aria-label="Résumé des commandes">
        <span><strong>{{ stats.total }}</strong> reçues</span>
        <span><strong>{{ stats.ongoing }}</strong> en cours</span>
        <span><strong>{{ stats.completed }}</strong> terminées</span>
        <span><strong>{{ stats.paid_total|number_format(2, ',', ' ') }} $</strong> encaissés (articles avant taxes)</span>
    </div>
    <form class="admin-filter shop-received-orders__filter" method="get" action="{{ base }}/mes-cremeries/{{ shop.id }}/commandes">
        <label>Statut <select name="status"><option value="">Tous</option>
            {% for key, label in statuses %}<option value="{{ key }}" {{ status == key ? 'selected' : '' }}>{{ label }}</option>{% endfor %}
        </select></label>
        <button type="submit" class="btn btn-outline">Actualiser / filtrer</button>
    </form>
    {% if orders is not empty %}
    <div class="account-orders__table-wrap">
        <table class="account-orders__table">
            <thead><tr><th scope="col">Commande</th><th scope="col">Date (UTC)</th><th scope="col">Retrait souhaité</th><th scope="col">Statut</th><th scope="col">Sous-total</th><th scope="col">Détails</th></tr></thead>
            <tbody>
            {% for order in orders %}
                <tr>
                    <th scope="row">{{ order.order_number }}</th>
                    <td>{{ order.created_at|date('d/m/Y H:i', 'UTC') }}</td>
                    <td>{% if order.pickup_datetime %}{{ order.pickup_datetime|date("d/m/Y H:i T", order.display_timezone) }}{% else %}Dès que possible{% endif %}</td>
                    <td><div class="account-orders__statuses">{% include 'components/order-status.php' with {order: order} only %}</div></td>
                    <td>{{ order.total_amount|number_format(2, ',', ' ') }} $</td>
                    <td><a class="btn btn-outline" href="{{ base }}/mes-cremeries/{{ shop.id }}/commandes/{{ order.id }}">Voir les détails</a></td>
                </tr>
            {% endfor %}
            </tbody>
        </table>
    </div>
    {% else %}<p>Aucune commande correspondant au filtre.</p>{% endif %}
</section>
{{ include('layouts/footer.php') }}
