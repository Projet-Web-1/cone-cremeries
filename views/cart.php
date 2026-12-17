{{ include('layouts/header.php', { title: 'Mon panier' }) }}
<section class="owner-shop-create catalog-management" aria-labelledby="cart-title" data-async-root="cart">
    <h1 id="cart-title">Mon panier</h1>
    {% if error %}<p role="alert" data-async-error>{{ error }}</p>{% endif %}
    {% include 'components/cart-items.php' %}
    {% if lines %}
        {% if checkoutToken %}
        <div class="catalog-add-panel">
            <h2>Retrait et paiement sur place</h2>
            <p>Paiement sur place lors du retrait. Montant des articles avant taxes.</p>
            <form method="post" action="{{ base }}/panier/confirmer" data-async-form="checkout">
                <input type="hidden" name="csrf_token" value="{{ csrfToken }}">
                <input type="hidden" name="checkout_token" value="{{ checkoutToken }}">
                <div class="pickup-choice">
                    <label for="pickup-at">Heure de retrait souhaitée</label>
                    <select name="pickup_at" id="pickup-at">
                        <option value="">Dès que possible à la prochaine ouverture</option>
                        {% for slot in pickupSlots %}
                        <option value="{{ slot.value }}" {% if selectedPickup == slot.value %}selected{% endif %}>{{ slot.day }} · {{ slot.label }}</option>
                        {% endfor %}
                    </select>
                    {% if pickupSlots %}<p>Heure locale de la crèmerie ({{ pickupTimezone }}). Créneau souhaité, à confirmer par le propriétaire.</p>
                    {% else %}<p>Aucun créneau planifié disponible pour le moment.</p>{% endif %}
                </div>
                <button class="btn btn-primary" type="submit" data-confirm="Confirmer cette commande pour retrait et paiement sur place ?">Confirmer ma commande</button>
            </form>
        </div>
        {% else %}<p role="status">Retire les articles indisponibles pour confirmer ta commande.</p>{% endif %}
        <form method="post" action="{{ base }}/panier" data-async-form="all"><input type="hidden" name="csrf_token" value="{{ csrfToken }}"><button class="btn btn-outline" type="submit" name="action" value="clear" data-confirm="Vider tous les articles du panier ?">Vider le panier</button></form>
    {% endif %}
    {% include 'components/cart-removed.php' %}
</section>
<script type="module" src="{{ asset }}/js/async-forms.js"></script>
{{ include('layouts/footer.php') }}
