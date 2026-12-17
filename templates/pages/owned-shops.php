{# Affiche les crèmeries actives et archivées du propriétaire connecté. #}
<section class="owned-shops" aria-labelledby="owned-shops-title">
    <h1 id="owned-shops-title">Mes crèmeries</h1>
    <a href="{{ base }}/mes-cremeries/ajouter" class="btn btn-primary">
        Ajouter une crèmerie
    </a>
    <h2>Crèmeries actives</h2>
    <div class="owned-shops__grid">
        {% for shop in shops %}
        <article class="owned-shop-card">
            <img src="{{ image_src(shop.image_url) }}" data-fallback-src="{{ fallbackImage }}" alt="">

            <h2>{{ shop.name }}</h2>
            <p>{{ shop.city }}</p>
            <a href="{{ base }}/mes-cremeries/{{ shop.id }}/modifier" class="btn btn-outline">Modifier la crèmerie</a>
            <a href="{{ base }}/mes-cremeries/{{ shop.id }}/categories-menu" class="btn btn-outline">Catégories du menu</a>
            <a href="{{ base }}/mes-cremeries/{{ shop.id }}/produits" class="btn btn-outline">Produits et options</a>
            <a href="{{ base }}/mes-cremeries/{{ shop.id }}/informations" class="btn btn-outline">Horaires</a>
            <a href="{{ base }}/shops/{{ shop.id }}" class="btn btn-outline">Voir la fiche</a>
            <a class="btn btn-outline" href="{{ base }}/mes-cremeries/{{ shop.id }}/commandes">Commandes reçues</a>
        </article>
        {% else %}
        <p>Tu n'as pas encore de crèmerie active.</p>
        {% endfor %}
    </div>
    <h2>Crèmeries archivées ({{ archivedShops|length }})</h2>
    <div class="owned-shops__grid">
        {% for shop in archivedShops %}
        <article class="owned-shop-card">
            <img src="{{ image_src(shop.image_url) }}" data-fallback-src="{{ fallbackImage }}" alt="">
            <h3>{{ shop.name }}</h3>
            <p>{{ shop.city }} — Archivée</p>
            <a class="btn btn-outline" href="{{ base }}/mes-cremeries/{{ shop.id }}/commandes">Commandes reçues</a>
            <form method="post" action="{{ base }}/mes-cremeries/{{ shop.id }}/restaurer">
                <input type="hidden" name="csrf_token" value="{{ restoreCsrfToken }}">
                <button type="submit" class="btn btn-primary">Restaurer</button>
            </form>
        </article>
        {% else %}
        <p>Aucune crèmerie archivée.</p>
        {% endfor %}
    </div>
</section>