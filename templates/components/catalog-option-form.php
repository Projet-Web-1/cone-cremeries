<form class="owner-shop-form catalog-option" method="post" action="{{ catalogUrl }}" data-async-form="option-list" {% if not choice %}data-option-create{% endif %}>
    <input type="hidden" name="csrf_token" value="{{ csrfToken }}">
    <input type="hidden" name="action" value="option">
    <input type="hidden" name="product_id" value="{{ product.id }}">
    {% if choice %}<input type="hidden" name="option_id" value="{{ choice.id }}">{% endif %}
    {% set suffix = choice.id|default('new') %}
    <label for="option-type-{{ suffix }}">Type</label>
    <select id="option-type-{{ suffix }}" name="type">
        {% for value, label in {size: 'Format', flavor: 'Saveur', topping: 'Supplément'} %}
        <option value="{{ value }}"{% if choice.type|default('size') == value %} selected{% endif %}>{{ label }}</option>
        {% endfor %}
    </select>
    <label for="option-name-{{ suffix }}">Nom</label><input id="option-name-{{ suffix }}" name="name" maxlength="100" value="{{ choice.name|default('') }}" required>
    <label for="option-price-{{ suffix }}">Supplément ($)</label><input id="option-price-{{ suffix }}" type="number" name="price_delta" min="0" max="99999999.99" step="0.01" value="{{ choice.price_delta|default('0.00') }}" required>
    <label for="option-active-{{ suffix }}">Visibilité</label><select id="option-active-{{ suffix }}" name="is_active"><option value="1"{% if not choice or choice.is_active %} selected{% endif %}>Visible</option><option value="0"{% if choice and not choice.is_active %} selected{% endif %}>Masquée</option></select>
    <button class="btn btn-primary" type="submit">{{ choice ? 'Enregistrer les modifications' : 'Ajouter l’option' }}</button>
</form>
