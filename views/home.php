{{ include('layouts/header.php', { title: 'Accueil' }) }}

<h1>Cône</h1>
<p>Découvrez les crèmeries près de chez vous.</p>

<p id="shop-status" role="status" aria-live="polite">
    {% if error|default('') %}{{ error }}{% else %}
    {% set resultCount = shops|length %}
    {{ resultCount }} {{ resultCount > 1 ? 'résultats' : 'résultat' }}
    {% endif %}
</p>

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

<script type="module" src="{{ asset }}/js/search.js"></script>

{{ include('layouts/footer.php') }}