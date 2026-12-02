{{ include('layouts/header.php', { title: 'Accueil' }) }}

<h1>Cône</h1>
<p>Découvrez les crèmeries près de chez vous.</p>
<section class="shop-card-container">
    {% for shop in shops %}
    {% include 'components/cremerie-card.php' with { shop: shop } %}
    {% endfor %}
</section>
{{ include('layouts/footer.php') }}