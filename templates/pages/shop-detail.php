<section class="shop-detail" aria-labelledby="shop-detail-title">
    <a href="{{ base }}/" class="btn btn-outline padelem">← Retour aux crèmeries</a>

    <div class="shop-detail-heading">
        <h1 id="shop-detail-title">{{ shop.name }}</h1>
        {% if isAuthenticated %}
        <form
            class="shop-favorite-button"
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
                {{ isFavorite ? 'Retirer des favoris' : 'Ajouter aux favoris' }}
            </button>
        </form>
        {% else %}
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
            {{ shop.city }}
        </span>
    </p>
    {% if canManageShop|default(false) %}
    <div class="shop-owner-actions">
        <a href="{{ base }}/mes-cremeries/{{ shop.id }}/modifier" class="btn btn-primary">
            Modifier la crèmerie
        </a>
        <details class="shop-owner-actions__archive">
            <summary class="btn btn-outline">Archiver la crèmerie</summary>

            <form method="post" action="{{ base }}/mes-cremeries/{{ shop.id }}/archiver">
                <input type="hidden" name="csrf_token" value="{{ archiveCsrfToken }}">

                <p>Après l’archivage, cette crèmerie ne sera plus visible dans le répertoire public.</p>

                <button type="submit" class="btn btn-primary">
                    Confirmer l’archivage
                </button>
            </form>
        </details>
    </div>

    {% endif %}
    {% if images is not empty %}
    <div class="shop-gallery">
        {% for image in images %}
        <img
            class="shop-gallery-image{% if loop.first %} shop-gallery-image-main{% endif %}"
            src="{{ image.image_url }}"
            alt="{{ image.alt_text ?? ('Photo ' ~ loop.index ~ ' de ' ~ shop.name) }}">
        {% endfor %}
    </div>
    {% endif %}

    <section class="shop-about" aria-labelledby="shop-about-title">
        <div class="shop-about-content">
            <h2 id="shop-about-title">À propos</h2>

            {% if shop.description %}
            <p>{{ shop.description }}</p>
            {% endif %}
        </div>

        <a href="{{ base }}/shops/{{ shop.id }}/menu" class="btn btn-primary">
            Voir le menu
        </a>
    </section>
    <div class="shop-reviews-layout">
        <section class="shop-reviews" aria-labelledby="shop-reviews-title">
            <h2 id="shop-reviews-title">Avis</h2>

            {% if reviewAverage is not null %}
            <p>Note moyenne {{ reviewAverage|number_format(1, ',', ' ') }}/5</p>
            {% endif %}

            {% for review in reviews %}
            <article class="shop-review">
                <h3>{{ review.author_name }}</h3>
                <p class="shop-review-rating">
                    <span class="shop-review-stars" aria-hidden="true">
                        {%- for star in 1..5 -%}
                        {{ star <= review.rating ? '★' : '☆' }}
                        {%- endfor -%}
                    </span>
                    <span>{{ review.rating }}/5</span>
                </p>
                <p>{{ review.comment }}</p>
            </article>
            {% else %}
            <p>Aucun avis pour cette crèmerie.</p>
            {% endfor %}
        </section>
        {% include 'components/shop-review-form.php' with { shopId: shop.id } %}
    </div>
</section>