<div data-cart-preview>
    {% if shop %}<h2>{{ shop.name }}</h2><a href="{{ base }}/shops/{{ shop.id }}/menu" class="btn btn-outline">Continuer mes achats</a>{% endif %}
    {% for line in lines %}
    <article class="catalog-list__item cart-line">
        <div><h3>{{ line.name }}</h3>
        {% for choice in line.options %}<p>{{ choice.name }} (+{{ choice.price_delta|number_format(2, ',', ' ') }} $)</p>{% endfor %}
        {% if line.can_edit %}<a href="{{ base }}/panier/{{ line.key }}/modifier" class="btn btn-outline">Modifier les options</a>{% endif %}
        {% if line.error %}<p role="alert">{{ line.error }} {{ line.can_edit ? 'Modifie ses options ou retire cet article.' : 'Retire cet article avant de commander.' }}</p>{% else %}<p>{{ line.unit|number_format(2, ',', ' ') }} $ × {{ line.quantity }} = <strong>{{ line.subtotal|number_format(2, ',', ' ') }} $</strong></p>{% endif %}</div>
        <form method="post" action="{{ base }}/panier" class="cart-line__actions" data-async-form="all">
            <input type="hidden" name="csrf_token" value="{{ csrfToken }}"><input type="hidden" name="key" value="{{ line.key }}">
            <label for="qty-{{ loop.index }}">Quantité</label><input id="qty-{{ loop.index }}" type="number" name="quantity" min="1" max="99" value="{{ line.quantity }}" required>
            <button class="btn btn-outline" type="submit" name="action" value="update">Actualiser</button>
            <button class="btn btn-danger" type="submit" name="action" value="remove" formnovalidate>Retirer</button>
        </form>
    </article>
    {% else %}<p>Ton panier est vide.</p><a class="btn btn-primary" href="{{ base }}/">Explorer les crèmeries</a>{% endfor %}
    {% if lines %}
        <p><strong>Sous-total avant taxes : {{ total|number_format(2, ',', ' ') }} $</strong></p>
    {% endif %}
</div>
