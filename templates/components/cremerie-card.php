{# Affiche le résumé d'une crèmerie et le lien vers sa fiche. #}
<article class="cremerie-card card-container">
    {% if shop.image_url %}
    <a href="{{ base }}/shops/{{ shop.id }}" aria-label="Voir la fiche de {{ shop.name }}">
        <img
            class="cremerie-img"
            src="{{ shop.image_url }}"
            alt="Photo de {{ shop.name }}">
    </a>
    {% endif %}

    <div class=" cremerie-card_content">
        <h3 class=" cremerie-card_title">{{ shop.name }}</h3>
        <!-- <p>{{is-open}}</p> -->
        <p class="cremerie-card_location">
            {{ shop.address }}<br>
            {{ shop.city }} {{ shop.province_code }} {{ shop.zip }}
        </p>

        <p class="cremerie-card_review_status">
            {% if shop.review_count > 0 %}
            {{ shop.average_rating|number_format(1, ',', ' ') }}/5
            ({{ shop.review_count }} avis)
            {% else %}
            Aucun avis
            {% endif %}
        </p>
        <p class=" cremerie-card_description"> <span>{{ shop.description }}</span></p>

        <a
            href="{{ base }}/shops/{{ shop.id }}"
            aria-label="Voir la fiche de {{ shop.name }}"
            class="btn btn-outline cremerie-card_link">
            Voir la fiche
        </a>

    </div>
</article>