{{ include('layouts/header.php', { title: 'Gestion des produits' }) }}
<section class="owner-shop-create catalog-management" aria-labelledby="catalog-title" data-async-root="catalog">
    {% set catalogUrl = base ~ '/mes-cremeries/' ~ shop.id ~ '/produits' %}
    <div class="catalog-actions">
        <a class="btn btn-outline" href="{{ base }}/mes-cremeries/{{ shop.id }}/modifier">← Modifier la crèmerie</a>
        <a class="btn btn-outline" href="{{ base }}/mes-cremeries/{{ shop.id }}/categories-menu">Gérer les catégories du menu</a>
        <a class="btn btn-outline" href="{{ base }}/shops/{{ shop.id }}/menu">Voir le menu public</a>
    </div>
    <h1 id="catalog-title">Produits — {{ shop.name }}</h1>
    {% if error %}<p role="alert" data-async-error>{{ error }}</p>{% endif %}
    <section data-async-part="product">
        {% if product %}<details class="catalog-editor"{% if error %} open{% endif %}><summary>Modifier les informations de {{ product.name }}</summary>{% else %}<h2>Ajouter un produit</h2>{% endif %}
        <form class="owner-shop-form" method="post" action="{{ catalogUrl }}" data-async-form="{{ product ? 'product,list' : 'all' }}">
            <input type="hidden" name="csrf_token" value="{{ csrfToken }}">
            <input type="hidden" name="action" value="product">
            {% if product %}<input type="hidden" name="product_id" value="{{ product.id }}">{% endif %}
            <label for="product-name">Nom</label><input id="product-name" name="name" value="{{ product.name|default('') }}" maxlength="150" required>
            <label for="product-price">Prix de base ($)</label><input id="product-price" name="price" type="number" min="0" max="99999999.99" step="0.01" value="{{ product.price|default('0.00') }}" required>
            <label for="product-category">Catégorie du menu</label>
            <select id="product-category" name="category_id"><option value="">Sans catégorie</option>{% for category in categories %}<option value="{{ category.id }}"{% if product and product.category_id == category.id %} selected{% endif %}>{{ category.name }}{% if not category.is_active %} (masquée){% endif %}</option>{% endfor %}</select>
            {% if categories is empty %}<p>Crée d'abord une <a href="{{ base }}/mes-cremeries/{{ shop.id }}/categories-menu">catégorie du menu</a> si tu souhaites classer ce produit.</p>{% endif %}
            <label for="product-description">Description</label><textarea id="product-description" name="description" maxlength="5000">{{ product.description|default('') }}</textarea>
            <image-preview class="catalog-image-preview" data-preview-alt="Aperçu du produit" data-catalog-image data-base="{{ base }}">
                <label for="product-image">URL de l’image (facultative)</label>
                <input id="product-image" data-image-url name="image_url" value="{{ product.image_url|default('') }}" maxlength="2048" placeholder="https://… ou /public/assets/…" inputmode="url" aria-describedby="product-image-status">
                <p id="product-image-status" data-image-status role="status"></p>
                <div data-image-preview>{% if product.image_url|default('') %}<img src="{{ image_src(product.image_url) }}" alt="Aperçu du produit">{% endif %}</div>
            </image-preview>
            <label for="product-active">Disponibilité</label><select id="product-active" name="is_active"><option value="1"{% if not product or product.is_active %} selected{% endif %}>Actif</option><option value="0"{% if product and not product.is_active %} selected{% endif %}>Masqué</option></select>
            <button class="btn btn-primary" type="submit">{{ product ? 'Enregistrer les modifications' : 'Créer le produit' }}</button>
        </form>
        {% if product %}</details>{% endif %}
    </section>
    {% if product %}
    <section data-async-part="options" class="catalog-options" aria-labelledby="options-title">
        <h2 id="options-title">Options du produit</h2>
        <p>Facultatif : le client peut choisir un format, une saveur et plusieurs suppléments. Chaque prix s'ajoute au prix de base.</p>
        {% set typeLabels = {size: 'Formats', flavor: 'Saveurs', topping: 'Suppléments'} %}
        <div class="catalog-add-panel">
            <h3>Ajouter une option</h3>
            {% include 'components/catalog-option-form.php' with {choice: null} %}
        </div>
        <div data-async-part="option-list">
        <h3>Options enregistrées ({{ options|length }})</h3>
        {% for type, label in typeLabels %}
            {% set group = options|filter(choice => choice.type == type) %}
            <h4>{{ label }} ({{ group|length }})</h4>
            <div class="catalog-list">
            {% for choice in group %}
                <details class="catalog-editor">
                    <summary class="catalog-option-summary">
                        <strong>{{ choice.name }}</strong>
                        <span>+{{ choice.price_delta|number_format(2, ',', ' ') }} $ · {{ choice.is_active ? 'Visible' : 'Masquée' }}</span>
                        <span class="catalog-edit-label">Modifier</span>
                    </summary>
                    {% include 'components/catalog-option-form.php' with {choice: choice} %}
                </details>
            {% else %}<p>Aucune option.</p>{% endfor %}
            </div>
        {% endfor %}
        </div>
        <a href="{{ catalogUrl }}" class="btn btn-outline">Ajouter un autre produit</a>
    </section>
    {% endif %}
    <section data-async-part="list">
        <h2>Produits existants ({{ products|length }})</h2>
        <div class="catalog-list">
        {% for item in products %}
            <article class="catalog-list__item">
                <div class="catalog-product-summary">
                    <img class="catalog-thumb" src="{{ image_src(item.image_url) }}" data-fallback-src="{{ fallbackImage }}" alt="">
                    <div><h3>{{ item.name }}</h3><p>{{ item.category_name|default('Sans catégorie') }} · {{ item.price|number_format(2, ',', ' ') }} $ · {{ item.is_active ? 'Actif' : 'Masqué' }}</p></div>
                </div>
                <a class="btn btn-outline" href="{{ catalogUrl }}/{{ item.id }}">Modifier / Options</a>
            </article>
        {% else %}<p>Aucun produit pour le moment.</p>{% endfor %}
        </div>
    </section>
</section>
<script type="module" src="{{ asset }}/js/image-preview.js"></script>
<script type="module" src="{{ asset }}/js/async-forms.js"></script>
{{ include('layouts/footer.php') }}
