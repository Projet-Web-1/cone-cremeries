{{ include('layouts/header.php', { title: 'Menu - ' ~ shop.name }) }}
<div class="shop-menu">
    {% include 'pages/shop-menu.php' %}
</div>
<script type="module" src="{{ asset }}/js/shop-menu.js"></script>
{{ include('layouts/footer.php') }}