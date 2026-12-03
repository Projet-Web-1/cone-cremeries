<article class="cremerie-card card-container">
    <a href="{{ base }}/shops/{{ shop.id }}" aria-label="Voir la fiche de {{ shop.name }}">
        {% if shop.image %}
        <img class="cremerie-img" src="{{ shop.image.url }}" alt="{{ shop.image.caption }}" loading="lazy">
        {% endif %}
    </a>
    <div class="cremerie-card_content">
        <h3 class="cremerie-card_title">{{ shop.name }}</h3>
        <p class="cremerie-card_location">
            {{ shop.address.street }}
            <br>
            {{ shop.address.city }}
            {{ shop.address.province_code }}
            {{ shop.address.postal_code }}
        </p>
        <p class="cremerie-card_review_status">
            {% if shop.review_count > 0 %}
            {{ shop.average_rating|number_format(1, ',', ' ') }}/5 ({{ shop.review_count }} avis)
            {% else %}
            Aucun avis
            {% endif %}
        </p>

        <p class="cremerie-card_description">{{ shop.description }}</p>
        {% if shop.categories is not empty %}
        <p>{{ shop.categories|join(', ') }}</p>
        {% endif %}
        <a href="{{ base }}/shops/{{ shop.id }}" class="btn btn-outline cremerie-card_link">
            Voir la fiche
        </a>
    </div>

</article>