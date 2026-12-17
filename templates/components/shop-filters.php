{# Affiche le formulaire de recherche et de filtrage des crèmeries. #}
<aside class="shop-filters" aria-labelledby="shop-filters-title">
    <h2 id="shop-filters-title">Recherche et filtres</h2>

    <form class="shop-filters__form" data-favorite-token="{{ logoutCsrfToken|default('') }}" data-heart-root="{{ asset }}/assets/icons/fiche-cremerie/" data-cities-url="{{ base }}/api/cities" data-stores-url="{{ base }}/api/stores" data-shop-url="{{ base }}/shops/" data-base="{{ base }}" data-fallback-image="{{ asset }}/assets/images/Creme_Glace/3_Boule/hero-pistache.webp" method="get" action="{{ base }}/">
        <div class="shop-filters__field">
            <label for="shop-search">Nom de la crèmerie</label>
            <input
                id="shop-search"
                name="q"
                type="search"
                placeholder="Nom d’une crèmerie"
                value="{{ filters.q|default('') }}">
        </div>

        <div class="shop-filters__quick">
            <button class="btn btn-outline shop-filters__toggle" type="button" data-filter-toggle
                aria-expanded="true" aria-controls="shop-filters-extra" hidden>Filtres</button>
        </div>

        <div id="shop-filters-extra" class="shop-filters__extra">
            <div class="shop-filters__field">
                <label for="shop-province">Province</label>
                <select id="shop-province" name="province_id">
                    <option value="">Toutes les provinces</option>
                    {% for province in provinces|default([]) %}
                    <option value="{{ province.id }}" {% if filters.province_id|default('') == province.id %} selected{% endif %}>
                        {{ province.name }}
                    </option>
                    {% endfor %}
                </select>
            </div>

            <div class="shop-filters__field">
                <label for="shop-city">Ville</label>
                <select id="shop-city" name="city_id">
                    <option value="">Toutes les villes</option>
                    {% for city in cities|default([]) %}
                    <option value="{{ city.id }}" {% if filters.city_id|default('') == city.id %} selected{% endif %}>
                        {{ city.name }}
                    </option>
                    {% endfor %}
                </select>
                <template id="all-city-options">
                    {% for city in allCities|default([]) %}
                    <option value="{{ city.id }}">{{ city.name }}</option>
                    {% endfor %}
                </template>
                <p id="city-status" role="status" hidden></p>
                <button id="city-retry" type="button" hidden>Réessayer</button>
            </div>
            <div class="shop-filters__field">
                <label for="shop-category">Catégorie</label>
                <select id="shop-category" name="category_id">
                    <option value="">Toutes les catégories</option>

                    {% for category in categories|default([]) %}
                    <option value="{{ category.id }}" {% if filters.category_id|default('') == category.id %} selected{% endif %}>
                        {{ category.name }}
                    </option>
                    {% endfor %}
                </select>
            </div>
            <div class="shop-filters__field">
                <label for="shop-sort">Trier par</label>
                <select id="shop-sort" name="sort">
                    <option value="name_asc">Nom (A à Z)</option>
                    <option value="name_desc" {% if filters.sort|default('') == 'name_desc' %} selected{% endif %}>
                        Nom (Z à A)
                    </option>
                    <option value="proximity" {% if filters.sort|default('') == 'proximity' %} selected{% endif %}>Les plus proches</option>
                </select>
                <input type="hidden" name="latitude" value="{{ filters.latitude|default('') }}" {% if filters.sort|default('') != 'proximity' %}disabled{% endif %}>
                <input type="hidden" name="longitude" value="{{ filters.longitude|default('') }}" {% if filters.sort|default('') != 'proximity' %}disabled{% endif %}>
            </div>
        </div>
        <p id="location-status" role="status" class="shop-filter-location">{% if filters.sort == 'proximity' %}Distances à vol d’oiseau, depuis la position approximative dans l’URL.{% endif %}</p>
        <noscript><p>Le tri par proximité nécessite JavaScript pour demander ta position.</p></noscript>

        <div class="shop-filters__actions">
            <button class="btn btn-primary" type="submit">Rechercher</button>
            <a href="{{ base }}/" data-filter-reset>Réinitialiser</a>
        </div>
    </form>
</aside>