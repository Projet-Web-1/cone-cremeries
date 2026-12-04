{{ include('layouts/header.php', { title: 'Accueil' }) }}

<h1>Cône</h1>
<p>Découvrez les crèmeries près de chez vous.</p>

{% if error|default('') %}
<p role="alert">{{ error }}</p>
{% else %}
{% set resultCount = shops|length %}
<p>{{ resultCount }} {{ resultCount > 1 ? 'résultats' : 'résultat' }}</p>
{% endif %}

<div class="shop-directory">
    {% include 'components/shop-filters.php' %}

    <section class="shop-card-container" aria-label="Crèmeries">
        {% for shop in shops %}
        {% include 'components/cremerie-card.php' with { shop: shop } %}
        {% else %}
        {% if not (error|default('')) %}
        <p>Aucune crèmerie trouvée.</p>
        {% endif %}
        {% endfor %}
    </section>
</div>

<script type="module" src="{{ asset }}/js/cities.js"></script>

{{ include('layouts/footer.php') }}