{{ include('layouts/header.php', { title: 'Accueil' }) }}

<div class="home-page">
    <section class="home-hero" aria-labelledby="home-title">
        <div class="home-hero__intro">
            <div class="home-hero__title">
                <h1 id="home-title">Trouvez votre prochaine crèmerie</h1>
            </div>
            <p>Découvrez les crèmeries indépendantes</p>
        </div>
        <div class="home-hero__visual">
            <img src="{{ asset }}/assets/images/Creme_Glace/3_Boule/hero-pistache.webp"
                width="1536" height="1024" alt="Trois boules de crème glacée à la pistache et à la vanille" fetchpriority="high">
        </div>
    </section>

    <div class="shop-directory">
        {% include 'components/shop-filters.php' %}

        <section id="shop-results" class="shop-results" aria-labelledby="shop-results-title">
            <div class="shop-results__heading">
                <h2 id="shop-results-title">Les crèmeries</h2>
                <p id="shop-status" role="status" aria-live="polite">
                    {% if error|default('') %}{{ error }}{% else %}
                    {% set resultCount = shops|length %}
                    {{ resultCount }} {{ resultCount > 1 ? 'crèmeries' : 'crèmerie' }}
                    {% endif %}
                </p>
            </div>
            <div class="shop-card-container">
                {% for shop in shops %}
                {% include 'components/cremerie-card.php' with { shop: shop } %}
                {% else %}
                {% if not (error|default('')) %}
                <p class="shop-results__empty">Aucune crèmerie trouvée.</p>
                {% endif %}
                {% endfor %}
            </div>
        </section>
    </div>
</div>

<script type="module" src="{{ asset }}/js/search.js"></script>

{{ include('layouts/footer.php') }}
