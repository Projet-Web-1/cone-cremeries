{{ include('layouts/header.php', { title: shop.name }) }}

{% include 'pages/shop-detail.php' %}
<script type="module" src="{{ asset }}/js/shop-gallery.js"></script>

{{ include('layouts/footer.php') }}