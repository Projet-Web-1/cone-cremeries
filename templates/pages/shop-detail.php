<section class="shop-detail" aria-labelledby="shop-detail-title">
    <a href="{{ base }}/" class="btn btn-outline padelem">← Retour aux crèmeries</a>

    <div class="shop-detail-heading">
        <h1 id="shop-detail-title">{{ shop.name }}</h1>
        {% if isAuthenticated and (canInteractWithShop or isFavorite) %}
        <form
            class="shop-favorite-button" data-favorite-form data-owned="{{ canInteractWithShop ? '0' : '1' }}" data-shop-id="{{ shop.id }}" data-favorite="{{ isFavorite ? '1' : '0' }}" data-favorite-base="{{ base }}/shops/{{ shop.id }}/favoris/"
            method="post"
            action="{{ base }}/shops/{{ shop.id }}/favoris/{{ isFavorite ? 'retirer' : 'ajouter' }}">
            <input type="hidden" name="csrf_token" value="{{ favoriteCsrfToken }}">

            <button type="submit" class="btn btn-outline">
                {% set heartLight = isFavorite ? 'heart_actif.svg' : 'heart_clair.svg' %}
                {% set heartDark = isFavorite ? 'heart_actif.svg' : 'heart_sombre.svg' %}

                <img
                    src="{{ asset }}/assets/icons/fiche-cremerie/{{ heartLight }}"
                    data-theme-src-light="{{ asset }}/assets/icons/fiche-cremerie/{{ heartLight }}"
                    data-theme-src-dark="{{ asset }}/assets/icons/fiche-cremerie/{{ heartDark }}"
                    width="16"
                    height="16"
                    alt="">
                <span data-favorite-label>{{ isFavorite ? 'Retirer des favoris' : 'Ajouter aux favoris' }}</span>
            </button>
        </form>
        {% elseif not isAuthenticated %}
        <a href="{{ base }}/se-connecter" class="btn btn-outline shop-favorite-button">
            Se connecter pour ajouter aux favoris
        </a>
        {% endif %}


    </div>
    <p class="shop-detail-location">
        <span>
            <img
                class="side-icon"
                src="{{ asset }}/assets/icons/fiche-cremerie/pin_clair.svg"
                data-theme-src-light="{{ asset }}/assets/icons/fiche-cremerie/pin_clair.svg"
                data-theme-src-dark="{{ asset }}/assets/icons/fiche-cremerie/pin_sombre.svg"
                alt="">
            {{ shop.address }} · {{ shop.city }} {{ shop.postal_code }}
        </span>
    </p>
    {% if canManageShop|default(false) %}
    <div class="shop-owner-actions">
        <a href="{{ base }}/mes-cremeries/{{ shop.id }}/modifier" class="btn btn-primary">
            Modifier la crèmerie
        </a>
        <a class="btn btn-outline" href="{{ base }}/mes-cremeries/{{ shop.id }}/informations">Horaires et coordonnées</a>
        <a class="btn btn-outline" href="{{ base }}/mes-cremeries/{{ shop.id }}/commandes">Commandes reçues</a>
        {% include 'components/Shop-archive-confirmation.php' with {
    shop: shop,
    base: base,
    asset: asset,
    archiveCsrfToken: archiveCsrfToken
} only %}
    </div>

    {% endif %}
    {% if images is not empty %}
    <div class="shop-gallery shop-carousel" data-gallery>
        <div class="shop-carousel__main">
            <img class="shop-gallery-image shop-gallery-image-main" data-gallery-main src="{{ image_src(images[0].image_url) }}" data-fallback-src="{{ fallbackImage }}" alt="{{ images[0].alt_text ?? ('Photo de ' ~ shop.name) }}">
            {% if images|length > 1 %}
            <div class="shop-carousel__controls" hidden>
                <button class="btn btn-outline shop-carousel__arrow" type="button" data-gallery-prev aria-label="Photo précédente"><svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 5l-7 7 7 7"/></svg></button>
                <span data-gallery-count aria-live="polite">1 / {{ images|length }}</span>
                <span class="shop-carousel__dots">{% for image in images %}<button type="button" data-gallery-index="{{ loop.index0 }}" aria-label="Photo {{ loop.index }}" aria-pressed="{{ loop.first ? 'true' : 'false' }}">{{ loop.index }}</button>{% endfor %}</span>
                <button class="btn btn-outline shop-carousel__arrow" type="button" data-gallery-next aria-label="Photo suivante"><svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 5l7 7-7 7"/></svg></button>
            </div>
            {% endif %}
        </div>
        {% if images|length > 1 %}
        <div class="shop-carousel__thumbs">
            {% for image in images %}
            <button type="button" data-gallery-photo data-src="{{ image_src(image.image_url) }}" data-alt="{{ image.alt_text ?? ('Photo ' ~ loop.index ~ ' de ' ~ shop.name) }}" aria-label="Afficher la photo {{ loop.index }}" {% if loop.first %}hidden{% endif %}>
                <img class="shop-gallery-image" src="{{ image_src(image.image_url) }}" data-fallback-src="{{ fallbackImage }}" alt="">
            </button>
            {% endfor %}
        </div>
        {% endif %}
    </div>
    {% else %}
    <img class="shop-gallery-image shop-gallery-image-main" src="{{ fallbackImage }}" alt="Illustration de crème glacée">
    {% endif %}

    <section class="shop-about" aria-labelledby="shop-about-title">
        <div class="shop-about-content">
            <h2 id="shop-about-title">À propos</h2>

            {% if shopCategories is not empty %}<p><strong>Catégories de la crèmerie :</strong> {{ shopCategories|join(' · ') }}</p>{% endif %}
            {% if shop.description %}
            <p>{{ shop.description }}</p>
            {% endif %}
        </div>

        <a href="{{ base }}/shops/{{ shop.id }}/menu" class="btn btn-primary">
            Voir le menu
        </a>
    </section>
    <section class="shop-public-info" aria-labelledby="shop-info-title">
        <h2 id="shop-info-title">Informations pratiques</h2>
        {% if shop.phone %}<p>Téléphone : <a href="tel:{{ shop.phone|replace({' ': '', '(': '', ')': '', '.': '', '-': ''}) }}">{{ shop.phone }}</a></p>{% endif %}
        {% if shop.website_url %}<p><a href="{{ shop.website_url }}" target="_blank" rel="noopener noreferrer">Site Web de la crèmerie</a></p>{% endif %}
        <h3>Horaires</h3>
        {% if isOpenNow is not null %}
        <p class="shop-hours-status">{{ isOpenNow ? 'Ouverte selon les horaires' : 'Fermée selon les horaires' }}</p>
        {% endif %}
        {% if hasShopHours %}
        <dl class="shop-hours-public">
            {% for day, label in dayNames %}
            <dt>{{ label }}</dt>
            <dd>{% for period in shopHours[day] %}{{ period.opens_at|slice(0,5) }} – {{ period.closes_at|slice(0,5) }}{% if not loop.last %}, {% endif %}{% else %}Fermé{% endfor %}</dd>
            {% endfor %}
        </dl>
        {% else %}<p>Horaires non renseignés.</p>{% endif %}
    </section>
    <div class="shop-reviews-layout" data-reviews-layout data-has-review="{{ hasReview ? '1' : '0' }}">
        <section class="shop-reviews" aria-labelledby="shop-reviews-title">
            <h2 id="shop-reviews-title">Avis</h2>

            {% if reviewAverage is not null %}
            <p>Note moyenne {{ reviewAverage|number_format(1, ',', ' ') }}/5</p>
            {% endif %}

            {% for review in reviews %}
            {% set isOwnReview = isAuthenticated and review.user_id == currentUser.id %}
            <article class="shop-review{{ isOwnReview ? ' shop-review--own' : '' }}">
                <h3>{{ review.author_name }}{% if isOwnReview %} <span class="shop-review-own-label">Mon avis</span>{% endif %}</h3>
                <p class="shop-review-rating">
                    <span class="shop-review-stars" aria-hidden="true">
                        {%- for star in 1..5 -%}
                        <span class="shop-review-star-display{{ star <= review.rating ? ' shop-review-star-display--full' : (star - 0.5 <= review.rating ? ' shop-review-star-display--half' : '') }}"></span>
                        {%- endfor -%}
                    </span>
                    <span>{{ review.rating|number_format(1, ',', '')|replace({',0': ''}) }}/5</span>
                </p>
                <p>{{ review.comment }}</p>
            </article>
            {% else %}
            <p>Aucun avis pour cette crèmerie.</p>
            {% endfor %}
        </section>
        {% if not isAuthenticated or canInteractWithShop or hasReview %}
        {% include 'components/shop-review-form.php' with { shopId: shop.id } %}
        {% endif %}
    </div>
</section>