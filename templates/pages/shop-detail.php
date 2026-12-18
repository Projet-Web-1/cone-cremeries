<section class="shop-detail" aria-labelledby="shop-detail-title">
    <a href="{{ base }}/" class="btn btn-outline shop-detail-back">← Retour aux crèmeries</a>

    <div class="shop-detail-heading">
        <h1 id="shop-detail-title">{{ shop.name }}</h1>
        <p class="shop-detail-location">
            <img class="side-icon" src="{{ asset }}/assets/icons/fiche-cremerie/pin_clair.svg"
                data-theme-src-light="{{ asset }}/assets/icons/fiche-cremerie/pin_clair.svg"
                data-theme-src-dark="{{ asset }}/assets/icons/fiche-cremerie/pin_sombre.svg" alt="">
            {{ shop.city }}{% if shop.province_code %}, {{ shop.province_code }}{% endif %}
        </p>
        {% if isAuthenticated and (canInteractWithShop or isFavorite) %}
        <form class="shop-favorite-button" data-favorite-form data-owned="{{ canInteractWithShop ? '0' : '1' }}"
            data-shop-id="{{ shop.id }}" data-favorite="{{ isFavorite ? '1' : '0' }}"
            data-favorite-base="{{ base }}/shops/{{ shop.id }}/favoris/" method="post"
            action="{{ base }}/shops/{{ shop.id }}/favoris/{{ isFavorite ? 'retirer' : 'ajouter' }}">
            <input type="hidden" name="csrf_token" value="{{ favoriteCsrfToken }}">

            <button type="submit" class="btn btn-outline" aria-pressed="{{ isFavorite ? 'true' : 'false' }}">
                {% set heartLight = isFavorite ? 'heart_actif.svg' : 'heart_clair.svg' %}
                {% set heartDark = isFavorite ? 'heart_actif.svg' : 'heart_sombre.svg' %}

                <img src="{{ asset }}/assets/icons/fiche-cremerie/{{ heartLight }}"
                    data-theme-src-light="{{ asset }}/assets/icons/fiche-cremerie/{{ heartLight }}"
                    data-theme-src-dark="{{ asset }}/assets/icons/fiche-cremerie/{{ heartDark }}" width="16" height="16"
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
    {% if canManageShop|default(false) %}
    <div class="shop-owner-actions">
        <a href="{{ base }}/mes-cremeries/{{ shop.id }}/modifier" class="btn btn-outline">
            Modifier la crèmerie
        </a>
        <a class="btn btn-outline" href="{{ base }}/mes-cremeries/{{ shop.id }}/informations">Horaires et
            coordonnées</a>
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
            <img class="shop-gallery-image shop-gallery-image-main" data-gallery-main
                src="{{ image_src(images[0].image_url) }}" data-fallback-src="{{ fallbackImage }}"
                alt="{{ images[0].alt_text ?? ('Photo de ' ~ shop.name) }}">
            {% if images|length > 1 %}
            <div class="shop-carousel__controls" hidden>
                <button class="btn btn-outline shop-carousel__arrow" type="button" data-gallery-prev
                    aria-label="Photo précédente"><svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true"
                        fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                        stroke-linejoin="round">
                        <path d="M15 5l-7 7 7 7" />
                    </svg></button>
                <span data-gallery-count aria-live="polite">1 / {{ images|length }}</span>
                <span class="shop-carousel__dots">{% for image in images %}<button type="button"
                        data-gallery-index="{{ loop.index0 }}" aria-label="Photo {{ loop.index }}"
                        aria-pressed="{{ loop.first ? 'true' : 'false' }}">{{ loop.index }}</button>{% endfor %}</span>
                <button class="btn btn-outline shop-carousel__arrow" type="button" data-gallery-next
                    aria-label="Photo suivante"><svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true"
                        fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                        stroke-linejoin="round">
                        <path d="M9 5l7 7-7 7" />
                    </svg></button>
            </div>
            {% endif %}
        </div>
        {% if images|length > 1 %}
        <div class="shop-carousel__thumbs">
            {% for image in images %}
            <button type="button" data-gallery-photo data-src="{{ image_src(image.image_url) }}"
                data-alt="{{ image.alt_text ?? ('Photo ' ~ loop.index ~ ' de ' ~ shop.name) }}"
                aria-label="Afficher la photo {{ loop.index }}" {% if loop.first %}hidden{% endif %}>
                <img class="shop-gallery-image" src="{{ image_src(image.image_url) }}"
                    data-fallback-src="{{ fallbackImage }}" alt="">
            </button>
            {% endfor %}
        </div>
        {% endif %}
    </div>
    {% else %}
    <img class="shop-gallery-image shop-gallery-image-main" src="{{ fallbackImage }}"
        alt="Illustration de crème glacée">
    {% endif %}

    <div class="shop-info-layout">
        <section class="shop-about" aria-labelledby="shop-about-title">
            <div class="shop-about-content">
                <h2 id="shop-about-title">À propos</h2>

                {% if shop.description %}
                <p>{{ shop.description }}</p>
                {% endif %}
                <p class="shop-about-address">
                    <img class="side-icon" src="{{ asset }}/assets/icons/fiche-cremerie/pin_clair.svg"
                        data-theme-src-light="{{ asset }}/assets/icons/fiche-cremerie/pin_clair.svg"
                        data-theme-src-dark="{{ asset }}/assets/icons/fiche-cremerie/pin_sombre.svg" alt="">
                    <span>{{ shop.address }}{% if shop.postal_code %} · {{ shop.postal_code }}{% endif %}</span>
                </p>
                {% if shopCategories is not empty %}
                <ul class="shop-about-categories" aria-label="Catégories de la crèmerie">
                    {% for category in shopCategories %}<li>{{ category }}</li>{% endfor %}
                </ul>
                {% endif %}
            </div>

            <a href="{{ base }}/shops/{{ shop.id }}/menu" class="btn btn-primary">
                Voir le menu
            </a>
        </section>
        <section class="shop-public-info" aria-labelledby="shop-info-title">
            <h2 id="shop-info-title">Informations pratiques</h2>
            {% if shop.phone %}<p>Téléphone : <a
                    href="tel:{{ shop.phone|replace({' ': '', '(': '', ')': '', '.': '', '-': ''}) }}">{{ shop.phone }}</a>
            </p>{% endif %}
            {% if shop.website_url %}<p><a href="{{ shop.website_url }}" target="_blank" rel="noopener noreferrer">Site
                    Web de la crèmerie</a></p>{% endif %}
            <h3>Horaires</h3>
            {% if isOpenNow is not null %}
            <p class="shop-hours-status">{{ isOpenNow ? 'Ouverte selon les horaires' : 'Fermée selon les horaires' }}
            </p>
            {% endif %}
            {% if hasShopHours %}
            <dl class="shop-hours-public">
                {% for day, label in dayNames %}
                <dt>{{ label }}</dt>
                <dd>{% for period in shopHours[day] %}{{ period.opens_at|slice(0,5) }} –
                    {{ period.closes_at|slice(0,5) }}{% if not loop.last %}, {% endif %}{% else %}Fermé{% endfor %}</dd>
                {% endfor %}
            </dl>
            {% else %}<p>Horaires non renseignés.</p>{% endif %}
        </section>
    </div>
    <div class="shop-reviews-layout" data-reviews-layout data-has-review="{{ hasReview ? '1' : '0' }}">
        <section class="shop-reviews" aria-labelledby="shop-reviews-title">
            <div class="shop-reviews-heading">
                <h2 id="shop-reviews-title">Avis</h2>
                {% if reviewAverage is not null %}
                {% set roundedAverage = (reviewAverage * 2)|round / 2 %}
                <div class="shop-review-average">
                    <p><strong>{{ reviewAverage|number_format(1, ',', ' ') }}</strong><span> / 5</span></p>
                    <span class="shop-review-stars" aria-hidden="true">
                        {% for star in 1..5 %}
                        <span
                            class="shop-review-star-display{{ star <= roundedAverage ? ' shop-review-star-display--full' : (star - 0.5 <= roundedAverage ? ' shop-review-star-display--half' : '') }}"></span>
                        {% endfor %}
                    </span>
                    <span class="shop-review-count">{{ reviews|length }} avis</span>
                </div>
                {% endif %}
            </div>

            {% for review in reviews %}
            {% set isOwnReview = isAuthenticated and review.user_id == currentUser.id %}
            <article class="shop-review{{ isOwnReview ? ' shop-review--own' : '' }}">
                <div class="shop-review-avatar" aria-hidden="true">
                    <span>{{ review.author_name|slice(0, 1)|upper }}</span>
                    {% if review.author_avatar|default('') %}
                    <img src="{{ image_src(review.author_avatar) }}" width="56" height="56" alt="" data-review-avatar>
                    {% endif %}
                </div>
                <div class="shop-review-content">
                    <div class="shop-review-author">
                        <h3>{{ review.author_name }}{% if isOwnReview %} <span class="shop-review-own-label">Mon
                                avis</span>{% endif %}</h3>
                        {% if review.created_at|default('') %}
                        <time
                            datetime="{{ review.created_at|date('Y-m-d', 'UTC') }}">{{ review.created_at|date('d/m/Y', 'UTC') }}</time>
                        {% endif %}
                    </div>
                    <p class="shop-review-rating">
                        <span class="shop-review-stars" aria-hidden="true">
                            {%- for star in 1..5 -%}
                            <span
                                class="shop-review-star-display{{ star <= review.rating ? ' shop-review-star-display--full' : (star - 0.5 <= review.rating ? ' shop-review-star-display--half' : '') }}"></span>
                            {%- endfor -%}
                        </span>
                        <span>{{ review.rating|number_format(1, ',', '')|replace({',0': ''}) }}/5</span>
                    </p>
                    <p class="shop-review-comment">{{ review.comment }}</p>
                </div>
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