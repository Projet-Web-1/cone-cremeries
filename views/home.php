{{ include('layouts/header.php', { title: 'Accueil' }) }}

<h1>Cône</h1>
<p>Découvrez les crèmeries près de chez vous.</p>
<div class="shop-directory">
    {% include 'components/shop-filters.php' %}
    <section class="shop-card-container" aria-label="Crèmeries">
        {% for shop in shops %}
        {% include 'components/cremerie-card.php' with { shop: shop } %}
        {% endfor %}
    </section>
</div>
{{ include('layouts/footer.php') }}