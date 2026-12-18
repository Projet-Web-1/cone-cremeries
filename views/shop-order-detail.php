{{ include('layouts/header.php', {title: 'Commande reçue ' ~ order.order_number}) }}
<section class="account-orders account-orders--receipt shop-received-detail" aria-labelledby="order-title" data-async-root="shop-order">
    <a class="purchase-back" href="{{ base }}/mes-cremeries/{{ shop.id }}/commandes">← Commandes reçues</a>
    <article class="order-receipt">
        <header class="order-receipt__header">
            <h1 id="order-title">Commande reçue</h1>
            <div class="order-receipt__identity">
                <p class="shop-received-detail__number">{{ order.order_number }}</p>
                <p>{{ shop.name }} · {{ order.created_at|date('d/m/Y H:i', 'UTC') }} UTC</p>
            <p>Retrait : {% if order.pickup_at %}<time datetime="{{ order.pickup_datetime|date('c', 'UTC') }}">{{ order.pickup_datetime|date('d/m/Y à H:i T', order.display_timezone) }}</time>{% else %}Dès que possible{% endif %}</p>
            <div class="account-orders__statuses">{% include 'components/order-status.php' with {order: order} only %}</div>
            </div>
        </header>
        {% include 'components/order-detail-items.php' with {items: order.items} only %}
        <div class="purchase-total"><span>Montant des articles avant taxes</span><strong>{{ order.total_amount|number_format(2, ',', ' ') }} $</strong></div>
        {% if error %}<p role="alert" data-async-error>{{ error }}</p>{% endif %}
        {% if nextStatuses %}
            <h2 class="shop-received-detail__title">Suivi de la commande</h2>
            {% set labels = {confirmed: 'Confirmer', preparing: 'Mettre en préparation', ready: 'Indiquer prête', completed: 'Confirmer le retrait et le paiement', cancelled: 'Annuler'} %}
            <form method="post" action="{{ base }}/mes-cremeries/{{ shop.id }}/commandes/{{ order.id }}" data-async-form="all" class="catalog-actions">
                <input type="hidden" name="csrf_token" value="{{ csrfToken }}">
                {% for status in nextStatuses %}
                <button type="submit" name="status" value="{{ status }}" class="btn {{ status == 'cancelled' ? 'btn-danger' : 'btn-primary' }}"{% if status == 'completed' %} data-confirm="As-tu bien reçu le paiement sur place et remis la commande ?"{% elseif status == 'cancelled' %} data-confirm="Annuler cette commande ?"{% endif %}>{{ labels[status] }}</button>
                {% endfor %}
            </form>
        {% else %}<p>Cette commande ne peut plus changer de statut.</p>{% endif %}
    </article>
</section>
<script type="module" src="{{ asset }}/js/async-forms.js"></script>
{{ include('layouts/footer.php') }}
