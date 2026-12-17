{# Affiche le résumé d'une crèmerie et le lien vers sa fiche. #}
<article class="cremerie-card card-container">
    {% set fallbackImage = asset ~ '/assets/images/Creme_Glace/3_Boule/hero-pistache.webp' %}
    {% if shop.is_owned %}<span class="cremerie-card__owned">Ma crèmerie</span>{% endif %}
    {% if shop.can_favorite or shop.is_favorite %}
    <form class="cremerie-card__favorite" data-favorite-form data-owned="{{ shop.is_owned ? '1' : '0' }}" data-shop-id="{{ shop.id }}" data-favorite="{{ shop.is_favorite ? '1' : '0' }}" data-favorite-base="{{ base }}/shops/{{ shop.id }}/favoris/" method="post" action="{{ base }}/shops/{{ shop.id }}/favoris/{{ shop.is_favorite ? 'retirer' : 'ajouter' }}">
        <input type="hidden" name="csrf_token" value="{{ logoutCsrfToken }}">
        {% set heart = shop.is_favorite ? 'heart_actif.svg' : 'heart_clair.svg' %}
        <button type="submit" class="btn btn-outline" aria-label="{{ shop.is_favorite ? 'Retirer des favoris' : 'Ajouter aux favoris' }}" aria-pressed="{{ shop.is_favorite ? 'true' : 'false' }}">
            <img src="{{ asset }}/assets/icons/fiche-cremerie/{{ heart }}" data-theme-src-light="{{ asset }}/assets/icons/fiche-cremerie/{{ heart }}" data-theme-src-dark="{{ asset }}/assets/icons/fiche-cremerie/{{ shop.is_favorite ? 'heart_actif.svg' : 'heart_sombre.svg' }}" alt="" width="20" height="20">
        </button>
    </form>
    {% endif %}
    <a href="{{ base }}/shops/{{ shop.id }}" aria-label="Voir la fiche de {{ shop.name }}">
        <img
            class="cremerie-img"
            loading="lazy" width="640" height="480"
            src="{{ image_src(shop.image_url) }}"
            data-fallback-src="{{ fallbackImage }}"
            alt="{{ shop.image_url ? 'Photo de ' ~ shop.name : 'Illustration de crème glacée' }}">
    </a>

    <div class="cremerie-card_content">
        <h3 class="cremerie-card_title">{{ shop.name }}</h3>
        <p class="cremerie-card_location">
            <span class="cremerie-card_city">{{ shop.city }}</span>
            <span class="cremerie-card_address">{{ shop.address }}<br>{{ shop.city }}{% if shop.province_code %} ({{ shop.province_code }}){% endif %}{% if shop.zip %} {{ shop.zip }}{% endif %}</span>
        </p>

        {% if shop.distance_km is defined and shop.distance_km is not null %}<p class="cremerie-card_distance">{% if shop.distance_approximate %}≈ {% endif %}{{ shop.distance_km|number_format(1, ",", " ") }} km{% if shop.distance_approximate %} (centre-ville){% endif %}</p>{% endif %}
        <p class="cremerie-card_review_status">
            {% if shop.review_count > 0 %}
            {% set roundedRating = (shop.average_rating * 2)|round / 2 %}
            <span class="cremerie-card_stars" aria-hidden="true">
                {% for star in 1..5 %}
                <span class="shop-review-star-display{{ star <= roundedRating ? ' shop-review-star-display--full' : (star - 0.5 <= roundedRating ? ' shop-review-star-display--half' : '') }}"></span>
                {% endfor %}
            </span>
            <span>{{ shop.average_rating|number_format(1, ',', ' ') }}/5 ({{ shop.review_count }} avis)</span>
            {% else %}
            Aucun avis
            {% endif %}
        </p>
        <p class="cremerie-card_description"> <span>{{ shop.description }}</span></p>

        <a
            href="{{ base }}/shops/{{ shop.id }}"
            aria-label="Voir la fiche de {{ shop.name }}"
            class="btn btn-outline cremerie-card_link">
            Voir la fiche
        </a>

    </div>
</article>