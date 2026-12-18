{{ include('layouts/header.php', { title: 'Mon panier' }) }}
<section class="owner-shop-create catalog-management cart-page" aria-labelledby="cart-title" data-async-root="cart">
    <a class="purchase-back"
        href="{{ base }}{{ shop ? '/shops/' ~ shop.id ~ '/menu' : '/' }}">{{ shop ? '← Retour à la carte' : '← Découvrir les crèmeries' }}</a>
    <h1 id="cart-title">Mon panier</h1>
    {% if error %}<p role="alert" data-async-error>{{ error }}</p>{% endif %}
    <div class="cart-page__layout{% if lines %} cart-page__layout--filled{% endif %}">
        {% include 'components/cart-items.php' %}
        {% if lines %}
        <aside class="cart-checkout catalog-add-panel" aria-labelledby="cart-summary-title">
            <h2 id="cart-summary-title">Résumé</h2>
            <p>{{ cartCount }} article{% if cartCount != 1 %}s{% endif %}</p>
            <div class="purchase-total"><span>Sous-total avant
                    taxes</span><strong>{{ total|number_format(2, ',', ' ') }} $</strong></div>
            {% if checkoutToken %}
            <h3>Retrait et paiement sur place</h3>
            <p>Paiement sur place lors du retrait. Montant des articles avant taxes.</p>
            <form method="post" action="{{ base }}/panier/confirmer" data-async-form="checkout">
                <input type="hidden" name="csrf_token" value="{{ csrfToken }}">
                <input type="hidden" name="checkout_token" value="{{ checkoutToken }}">
                <div class="pickup-choice">
                    <label for="pickup-at">Heure de retrait souhaitée</label>
                    <select name="pickup_at" id="pickup-at">
                        <option value="">Dès que possible à la prochaine ouverture</option>
                        {% for slot in pickupSlots %}
                        <option value="{{ slot.value }}" {% if selectedPickup == slot.value %}selected{% endif %}>
                            {{ slot.day }} · {{ slot.label }}</option>
                        {% endfor %}
                    </select>
                    {% if pickupSlots is empty %}
                    <p>Aucun créneau planifié disponible pour le moment.</p>
                    {% endif %}
                </div>
                <button class="btn btn-primary" type="submit"
                    data-confirm="Confirmer cette commande pour retrait et paiement sur place ?">Confirmer ma
                    commande</button>
            </form>
            {% else %}<p role="status">Retire les articles indisponibles pour confirmer ta commande.</p>{% endif %}
            {% if shop %}<a class="purchase-back cart-checkout__continue"
                href="{{ base }}/shops/{{ shop.id }}/menu">Continuer mes achats</a>{% endif %}
            <form method="post" action="{{ base }}/panier" data-async-form="all"><input type="hidden" name="csrf_token"
                    value="{{ csrfToken }}"><button class="btn btn-outline" type="submit" name="action" value="clear"
                    data-confirm="Vider tous les articles du panier ?">Vider le panier</button></form>
        </aside>
        {% endif %}
    </div>
    {% include 'components/cart-removed.php' %}
</section>
<script type="module" src="{{ asset }}/js/async-forms.js"></script>
{{ include('layouts/footer.php') }}