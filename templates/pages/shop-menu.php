{% set shopUrl = base ~ '/shops/' ~ shop.id %}
{% set menuUrl = shopUrl ~ '/menu' %}
{% set selectedCategory = selectedCategoryId|default(null) %}

<a href="{{ shopUrl }}" class="btn btn-outline menu-back-link">
    <span aria-hidden="true">←</span>
    Retour à la fiche
</a>

{% set extraImages = images|default([])|filter(photo => photo.image_url != shop.image_url) %}

<section class="shop-menu-hero" aria-labelledby="shop-menu-title">
    <img
        class="shop-menu-hero-image"
        src="{{ image_src(shop.image_url) }}" data-fallback-src="{{ fallbackImage }}"
        alt="{{ shop.image_url ? 'Photo de ' ~ shop.name : 'Illustration de crème glacée' }}">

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
                src="{{ image_src(photo.image_url) }}" data-fallback-src="{{ fallbackImage }}"
                alt="Photo supplémentaire {{ loop.index }} de {{ shop.name }}">
            {% endfor %}
        </div>
        {% endif %}
    </div>
</section>

<section aria-labelledby="menu-title">
    <h2 id="menu-title">À la carte</h2>
    {% if isAuthenticated and (currentUser.role == 'admin' or (currentUser.role == 'owner' and currentUser.id == shop.owner_id)) %}<a class="btn btn-outline" href="{{ base }}/mes-cremeries/{{ shop.id }}/produits">Gérer les produits et options</a>{% endif %}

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
            <img class="menu-product-image" src="{{ image_src(product.image_url) }}" data-fallback-src="{{ fallbackImage }}" alt="">

            <h3>{{ product.name }}</h3>

            {% if product.description|default('') %}
            <p>{{ product.description }}</p>
            {% endif %}

            <p class="menu-product-price">
                {{ product.price|number_format(2, ',', ' ') }}&nbsp;$
            </p>
            <a href="{{ shopUrl }}/produits/{{ product.id }}" class="btn btn-primary menu-product-customize">
                Personnaliser
            </a>
        </article>
        {% else %}
        <p>Aucun produit à afficher dans ce menu.</p>
        {% endfor %}
    </div>
</section>