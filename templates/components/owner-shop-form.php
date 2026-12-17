{# Affiche les informations et les URL d'images d'une crèmerie. #}
<form method="post" action="{{ base }}{{ formShop is defined ? '/mes-cremeries/' ~ formShop.id ~ '/modifier' : '/mes-cremeries/ajouter' }}" class="owner-shop-form" data-owner-shop-form data-cities-url="{{ base }}/api/cities">
    <input type="hidden" name="csrf_token" value="{{ csrfToken }}">
    {% if shopUpdateError is defined %}
    <p role="alert">{{ shopUpdateError }}</p>
    {% endif %}
    <fieldset>
        <legend>Informations</legend>

        <label for="shop-name">Nom</label>
        <input id="shop-name" name="name" value="{{ formShop.name|default('') }}" maxlength="150" required>

        <label for="shop-description">Description</label>
        <textarea id="shop-description" name="description" rows="4">{{ formShop.description|default('') }}</textarea>

        <label for="shop-address">Adresse</label>
        <input id="shop-address" name="address" value="{{ formShop.address|default('') }}" maxlength="255" required>

        <label for="shop-province">Province</label>
        <select id="shop-province" name="province_id" required>
            <option value="">Choisir une province</option>
            {% for province in provinces %}
            <option value="{{ province.id }}" {% if formShop.province_id|default(null) == province.id %} selected{% endif %}>
                {{ province.name }}
            </option>
            {% endfor %}
        </select>

        <label for="shop-city">Ville</label>
        <select id="shop-city" name="city_id" required>
            <option value="">Choisir une ville</option>
            {% for province in provinces %}
            {% set cities = citiesByProvince[province.id]|default([]) %}

            {% if cities is not empty %}
            <optgroup label="{{ province.name }}">
                {% for city in cities %}
                <option value="{{ city.id }}" {% if formShop.city_id|default(null) == city.id %} selected{% endif %}>
                    {{ city.name }}
                </option>
                {% endfor %}
            </optgroup>
            {% endif %}
            {% endfor %}
        </select>

        <p data-owner-city-status role="status" hidden></p>
        <button type="button" class="btn btn-outline" data-owner-city-retry hidden>Réessayer</button>

        <label for="shop-postal-code">Code postal</label>
        <input id="shop-postal-code" name="postal_code" value="{{ formShop.postal_code|default('') }}" maxlength="7" autocomplete="postal-code" required>
    </fieldset>
    <fieldset class="owner-shop-form__categories">
        <legend>Catégories de la crèmerie (recherche)</legend>
        <p class="shop-category-help">Ces catégories aident les visiteurs à trouver ta crèmerie. Les catégories des produits se créent séparément dans la gestion du menu.</p>

        <input type="hidden" name="categories_present" value="1">

        {% for category in categories %}
        <label>
            <input type="checkbox"
                name="category_ids[]"
                value="{{ category.id }}"
                {% if (category.id + 0) in selectedCategoryIds %}checked{% endif %}>
            {{ category.name }}
        </label>
        {% else %}
        <p>Aucune catégorie disponible.</p>
        {% endfor %}
    </fieldset>
    <fieldset data-shop-images>
        <legend>Images</legend>
        <p>Une image principale obligatoire, deux images supplémentaires au maximum.</p>

        {% for position in 1..3 %}
        {% set imageUrl = imageUrls[position - 1]|default('') %}

        <div class="owner-shop-form__image" data-image-row>
            <h3>{{ position == 1 ? 'Image 1 — Principale' : 'Image ' ~ position }}</h3>
            {% if position > 1 %}
            <button type="button" class="btn btn-outline" data-remove-image hidden>Retirer cette image</button>
            {% endif %}

            <image-preview data-preview-alt="Aperçu de l'image {{ position }}">
                <label for="shop-image-{{ position }}">
                    URL de l'image{{ position > 1 ? ' (facultative)' : '' }}
                </label>

                <input type="text" inputmode="url" data-image-url
                    id="shop-image-{{ position }}"
                    name="image_urls[{{ position - 1 }}]"
                    value="{{ submittedImageUrls is defined ? submittedImageUrls[position - 1]|default('') : imageUrl }}"
                    aria-describedby="shop-image-status-{{ position }}"
                    maxlength="2048"
                    {% if position == 1 %}required{% endif %}>

                <p id="shop-image-status-{{ position }}" data-image-status role="status"></p>

                <div class="owner-shop-form__image-preview" data-image-preview>
                    {% if imageUrl %}
                    <img src="{{ imageUrl }}" alt="Aperçu de l'image {{ position }}" loading="lazy">
                    {% endif %}
                </div>
            </image-preview>
            {% set index = position - 1 %}
            {% set savedAlt = imageAltTexts[index] ?? null %}
            {% set savedKind = savedAlt is null
            ? ''
            : (savedAlt is same as('') ? 'decorative' : 'informative') %}

            {% set imageKind = submittedImageKinds is defined
            ? (submittedImageKinds[index] ?? '')
            : savedKind %}

            {% set imageAlt = submittedImageAltTexts is defined
            ? (submittedImageAltTexts[index] ?? '')
            : (savedAlt ?? '') %}
            <fieldset class="owner-shop-form__image-purpose">
                <legend>Cette image apporte-t-elle une information utile ?</legend>

                <label>
                    <input type="radio" name="image_kinds[{{ index }}]" value="informative" {% if imageKind == 'informative' %}checked{% endif %}>
                    Oui, elle montre quelque chose d'utile
                </label>

                <label>
                    <input type="radio" name="image_kinds[{{ index }}]" value="decorative" {% if imageKind == 'decorative' %}checked{% endif %}>
                    Non, elle est décorative
                </label>
            </fieldset>

            <label for="shop-image-alt-{{ position }}">Description de l'image</label>
            <input type="text"
                id="shop-image-alt-{{ position }}"
                name="image_alts[{{ index }}]"
                value="{{ imageAlt }}"
                maxlength="255">

        </div>
        {% endfor %}
        <button type="button" class="btn btn-outline" data-add-image hidden>+ Ajouter une image</button>
        <p data-image-count role="status" hidden></p>
    </fieldset>
    {% if shopError %}
    <p role="alert">{{ shopError }}</p>
    {% endif %}
    <a href="{{ base }}{{ currentUser.role|default('') == 'admin' ? '/admin/cremeries' : '/mes-cremeries' }}" class="btn btn-outline">Annuler</a>
    <button type="submit" class="btn btn-primary">
        {{ formShop is defined ? 'Enregistrer les modifications' : 'Ajouter la crèmerie' }}
    </button>
</form>
<script type="module" src="{{ asset }}/js/image-preview.js"></script>
<script type="module" src="{{ asset }}/js/owner-shop-image-alt.js"></script>
<script type="module" src="{{ asset }}/js/owner-shop-images.js"></script>
<script type="module" src="{{ asset }}/js/profile-controls.js"></script>
