{{ include('layouts/header.php', { title: 'Commande ' ~ order.order_number }) }}
{% include 'pages/account-order-detail.php' %}
{{ include('layouts/footer.php') }}