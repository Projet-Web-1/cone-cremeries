{# Affiche les crèmeries actives du propriétaire connecté. #}
<section class="owned-shops" aria-labelledby="owned-shops-title">
    <h1 id="owned-shops-title">Mes crèmeries</h1>
    <a href="{{ base }}/mes-cremeries/ajouter" class="btn btn-primary">
        Ajouter une crèmerie
    </a>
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
            <a href="{{ base }}/shops/{{ shop.id }}" class="btn btn-outline">
                Gérer
            </a>
        </article>
        {% else %}
        <p>Tu n'as pas encore de crèmerie active.</p>
        {% endfor %}
    </div>
</section>