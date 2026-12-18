<div data-cart-preview>
    {% if shop %}<div class="cart-shop"><h2>{{ shop.name }}</h2><a href="{{ base }}/shops/{{ shop.id }}/menu" class="purchase-back cart-shop__continue">Continuer mes achats</a></div>{% endif %}
    {% for line in lines %}
    <article class="catalog-list__item cart-line">
        <div class="cart-line__product">
            {% if line.can_edit %}
            <img class="cart-line__image" src="{{ image_src(productImages[line.product_id]|default(null)) }}" data-fallback-src="{{ fallbackImage }}" alt="" loading="lazy">
            {% endif %}
            <div class="cart-line__info">
                <h3>{{ line.name }}</h3>
                {% for choice in line.options %}<p>{{ choice.name }} (+{{ choice.price_delta|number_format(2, ',', ' ') }} $)</p>{% endfor %}
                {% if line.error %}
                    <p role="alert">{{ line.error }} {{ line.can_edit ? 'Modifie ses options ou retire cet article.' : 'Retire cet article avant de commander.' }}</p>
                {% else %}
                    <p>{{ line.unit|number_format(2, ',', ' ') }} $ × {{ line.quantity }}</p>
                {% endif %}
            </div>
            {% if not line.error %}<strong class="purchase-price cart-line__price">{{ line.subtotal|number_format(2, ',', ' ') }} $</strong>{% endif %}
        </div>
        <form method="post" action="{{ base }}/panier" class="cart-line__actions" data-async-form="all">
            <input type="hidden" name="csrf_token" value="{{ csrfToken }}"><input type="hidden" name="key" value="{{ line.key }}">
            <label class="cart-line__quantity"><span>Quantité</span><input type="number" name="quantity" min="1" max="99" value="{{ line.quantity }}" required></label>
            <button class="btn btn-outline" type="submit" name="action" value="update">Actualiser</button>
            {% if line.can_edit %}<a href="{{ base }}/panier/{{ line.key }}/modifier" class="btn btn-outline">Modifier les options</a>{% endif %}
            <button class="btn btn-outline cart-line__remove" type="submit" name="action" value="remove" formnovalidate>Retirer</button>
        </form>
    </article>
    {% else %}
    <div class="cart-empty">
        <span class="cart-empty__icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"><path d="M3 4h2l2.2 10h11.7l2-7H6"/><circle cx="9" cy="19" r="1.3"/><circle cx="18" cy="19" r="1.3"/></svg>
        </span>
        <h2>Votre panier est vide</h2>
        <p>Choisissez un article du menu pour commencer.</p>
        <a class="btn btn-primary" href="{{ base }}/">Découvrir les crèmeries</a>
    </div>
    {% endfor %}
    {% if lines %}
        <div class="purchase-total cart-preview__total"><span>Sous-total avant taxes</span><strong>{{ total|number_format(2, ',', ' ') }} $</strong></div>
    {% endif %}
</div>
