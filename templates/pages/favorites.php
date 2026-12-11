<section class="owned-shops" aria-labelledby="favorites-title">
    <h1 id="favorites-title">Mes favoris</h1>

    <div class="owned-shops__grid">
        {% for shop in shops %}
        <article class="owned-shop-card">
            {% if shop.image_url %}
            <img src="{{ shop.image_url }}" alt="">
            {% else %}
            <div class="owned-shop-card__placeholder">Photo à venir</div>
            {% endif %}

            <h2>{{ shop.name }}</h2>
            <p>{{ shop.city }}</p>

            <form method="post" data-favorite-form data-remove-card data-shop-id="{{ shop.id }}" data-favorite="1" data-favorite-base="{{ base }}/shops/{{ shop.id }}/favoris/" action="{{ base }}/shops/{{ shop.id }}/favoris/retirer">
                <input type="hidden" name="csrf_token" value="{{ logoutCsrfToken }}">
                <button class="btn btn-outline" type="submit"><span data-favorite-label>Retirer des favoris</span></button>
            </form>
            <a href="{{ base }}/shops/{{ shop.id }}" class="btn btn-outline">
                Voir la fiche
            </a>
        </article>
        {% else %}
        <p>Tu n'as pas encore de crèmerie en favori.</p>
        {% endfor %}
    </div>

    {% if shops is empty %}
    <a href="{{ base }}/" class="btn btn-outline">Découvrir les crèmeries</a>
    {% endif %}
</section>