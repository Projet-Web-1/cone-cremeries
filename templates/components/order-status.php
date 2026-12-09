{% set statuses = {'pending':'En attente','confirmed':'Confirmée','preparing':'En préparation','ready':'Prête','completed':'Terminée','cancelled':'Annulée'} %}
<span class="order-status{% if order.status == 'cancelled' %} order-status--cancelled{% endif %}">{{ statuses[order.status]|default(order.status) }}</span>
<span class="order-status{% if order.payment_status == 'paid' %} order-status--paid{% endif %}">{{ order.payment_status == 'paid' ? 'Payée' : 'Non payée' }}</span>
