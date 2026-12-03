{{ include('layouts/header.php', { title: 'Accueil' }) }}
<h1>Cône</h1>
<p>Découvrez les crèmeries près de chez vous.</p>
{% if error %}
<p role="alert">{{ error }}</p>
{% endif %}
<p>{{ shops|length }} résultat(s)</p>
<div class="shop-directory">
    {% include 'components/shop-filters.php' %}
    <section class="shop-card-container" aria-label="Crèmeries">
        {% for shop in shops %}
        {% include 'components/cremerie-card.php'
                with { shop: shop } %}
        {% else %}
        <p>Aucune crèmerie trouvée.</p>
        {% endfor %}
    </section>
</div>

{{ include('layouts/footer.php') }}