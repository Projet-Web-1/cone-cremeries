{{ include('layouts/header.php', { title: 'Personnaliser - ' ~ product.name }) }}
<section class="owner-shop-create catalog-management customize-page" aria-labelledby="customize-title" data-async-root="customize">
    <a class="purchase-back" href="{{ base }}{{ editKey ? '/panier' : '/shops/' ~ product.shop_id ~ '/menu' }}">{{ editKey ? '← Retour au panier' : '← Retour au menu' }}</a>
    <div class="customize-product">
        <img class="catalog-product-image" src="{{ image_src(product.image_url) }}" data-fallback-src="{{ fallbackImage }}" alt="">
        <div>
            <p class="customize-product__shop">{{ product.shop_name }}</p>
            <h1 id="customize-title">{{ editKey ? 'Modifier : ' : '' }}{{ product.name }}</h1>
            <p class="purchase-price">{{ product.price|number_format(2, ',', ' ') }} $</p>
            {% if product.description %}<p>{{ product.description }}</p>{% endif %}
        </div>
    </div>
    {% if error %}<p role="alert" data-async-error>{{ error }} <a href="{{ base }}/panier">Voir mon panier</a></p>{% endif %}
    <form method="post" action="{{ base }}{{ editKey ? '/panier/' ~ editKey ~ '/modifier' : '/shops/' ~ product.shop_id ~ '/produits/' ~ product.id }}" data-customize {% if not editKey %}data-async-form="cart-add"{% endif %} data-base-cents="{{ baseCents }}" class="owner-shop-form">
        <input type="hidden" name="csrf_token" value="{{ csrfToken }}">
        {% set labels = {size: 'Format', flavor: 'Saveur', topping: 'Suppléments'} %}
        {% for type, choices in groups %}
            {% if choices is not empty %}
            <fieldset class="catalog-choices"><legend>{{ labels[type] }}</legend>
                {% if type != 'topping' %}<label><input type="radio" name="options[{{ type }}]" value="" data-option-cents="0" {% if type not in chosenTypes %}checked{% endif %}> Standard (inclus)</label>{% endif %}
                {% for choice in choices %}
                    <label><input type="{{ type == 'topping' ? 'checkbox' : 'radio' }}" name="{{ type == 'topping' ? 'options[]' : 'options[' ~ type ~ ']' }}" value="{{ choice.id }}" data-option-cents="{{ choice.cents }}" {% if (choice.id + 0) in chosenIds %}checked{% endif %}> {{ choice.name }} (+{{ choice.price_delta|number_format(2, ',', ' ') }} $)</label>
                {% endfor %}
            </fieldset>
            {% endif %}
        {% endfor %}
        <div class="customize-summary">
            <div class="customize-quantity"><label for="customize-quantity">Quantité</label><input id="customize-quantity" type="number" name="quantity" min="1" max="99" value="{{ quantity }}" required></div>
            <div class="purchase-total"><span>Sous-total avant taxes</span><strong data-customize-total aria-live="polite">{{ initialTotal|number_format(2, ',', ' ') }} $</strong></div>
        </div>
        {% if canOrder %}<button class="btn btn-primary" type="submit">{{ editKey ? 'Enregistrer les modifications' : 'Ajouter au panier' }}</button><a class="btn btn-outline catalog-cart-link" href="{{ base }}/panier">Voir mon panier</a>
        {% elseif not isAuthenticated %}<a class="btn btn-primary" href="{{ base }}/se-connecter">Se connecter pour commander</a>
        {% elseif currentUser.role == 'admin' %}<p>Le compte administrateur sert à la gestion. Connecte-toi avec un compte client pour commander.</p>{% else %}<p>Tu ne peux pas commander dans ta propre crèmerie.</p>{% endif %}
    </form>
</section>
<script type="module" src="{{ asset }}/js/product-customize.js"></script>
<script type="module" src="{{ asset }}/js/async-forms.js"></script>
{{ include('layouts/footer.php') }}
