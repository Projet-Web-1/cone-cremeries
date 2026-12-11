{% set shopUrl = base ~ '/shops/' ~ shop.id %}
{% set menuUrl = shopUrl ~ '/menu' %}
{% set selectedCategory = selectedCategoryId|default(null) %}

<a href="{{ shopUrl }}" class="btn btn-outline menu-back-link">
    <span aria-hidden="true">←</span>
    Retour à la fiche
</a>

{% set extraImages = images|default([])|filter(photo => photo.image_url != shop.image_url) %}

<section class="shop-menu-hero" aria-labelledby="shop-menu-title">
    {% if shop.image_url %}
    <img
        class="shop-menu-hero-image"
        src="{{ shop.image_url }}"
        alt="Photo de {{ shop.name }}">
    {% endif %}

    <div>
        <h1 id="shop-menu-title">{{ shop.name }}</h1>

        <p class="shop-menu-location">
            <img
                src="{{ asset }}/assets/icons/fiche-cremerie/pin_clair.svg"
                data-theme-src-light="{{ asset }}/assets/icons/fiche-cremerie/pin_clair.svg"
                data-theme-src-dark="{{ asset }}/assets/icons/fiche-cremerie/pin_sombre.svg"
                width="16"
                height="16"
                alt="">
            {{ shop.city }}
        </p>

        {% if shop.description %}
        <p class="shop-menu-description">{{ shop.description }}</p>
        {% endif %}

        {% if extraImages is not empty %}
        <div class="shop-menu-thumbnails">
            {% for photo in extraImages %}
            <img
                src="{{ photo.image_url }}"
                alt="Photo supplémentaire {{ loop.index }} de {{ shop.name }}">
            {% endfor %}
        </div>
        {% endif %}
    </div>
</section>

<section aria-labelledby="menu-title">
    <h2 id="menu-title">À la carte</h2>

    <nav data-menu-filters class="menu-filters" aria-label="Catégories du menu">
        <a href="{{ menuUrl }}" class="filtre-bouton" {% if selectedCategory is null %} aria-current="page" {% endif %}>
            Tout
        </a>

        {% for category in categories|default([]) %}
        <a
            href="{{ menuUrl }}?category_id={{ category.id }}"
            class="filtre-bouton"
            {% if selectedCategory == category.id %}aria-current="page" {% endif %}>
            {{ category.name }}
        </a>
        {% endfor %}
    </nav>

    <p data-menu-status class="menu-filter-status" role="status" aria-live="polite"></p>
    <div class="menu-product-grid" data-menu-products aria-busy="false">
        {% for product in products|default([]) %}
        <article class="menu-product-card">
            {% if product.image_url|default('') %}
            <img class="menu-product-image" src="{{ product.image_url }}" alt="">
            {% endif %}

            <h3>{{ product.name }}</h3>

            {% if product.description|default('') %}
            <p>{{ product.description }}</p>
            {% endif %}

            <p class="menu-product-price">
                {{ product.price|number_format(2, ',', ' ') }}&nbsp;$
            </p>
            <button type="button" class="btn btn-primary menu-product-customize" disabled>
                Personnaliser
            </button>
        </article>
        {% else %}
        <p>Aucun produit à afficher dans ce menu.</p>
        {% endfor %}
    </div>
</section>