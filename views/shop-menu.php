{{ include('layouts/header.php', { title: 'Menu - ' ~ shop.name }) }}
<div class="shop-menu">
    {% include 'pages/shop-menu.php' %}
</div>
{{ include('layouts/footer.php') }}