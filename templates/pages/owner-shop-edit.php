{# Affiche le formulaire prérempli de modification d'une crèmerie. #}
<section class="owner-shop-create" aria-labelledby="owner-shop-edit-title">
    {% if currentUser.role|default('') == 'admin' %}
    <a href="{{ base }}/admin/cremeries" class="btn btn-outline">
        ← Retour à la gestion des crèmeries
    </a>
    {% else %}
    <a href="{{ base }}/shops/{{ formShop.id }}" class="btn btn-outline">
        ← Retour à la fiche
    </a>
    {% endif %}

    <h1 id="owner-shop-edit-title">Modifier une crèmerie</h1>

    <a href="{{ base }}/mes-cremeries/{{ formShop.id }}/commandes" class="btn btn-outline">Commandes reçues</a>
    <a href="{{ base }}/mes-cremeries/{{ formShop.id }}/categories-menu" class="btn btn-outline">Gérer les catégories du menu</a>

    {% if not formShop.deleted_at %}<a href="{{ base }}/mes-cremeries/{{ formShop.id }}/produits" class="btn btn-outline">Gérer les produits et options</a>{% endif %}

    {% if not formShop.deleted_at %}<a href="{{ base }}/mes-cremeries/{{ formShop.id }}/informations" class="btn btn-outline">Horaires et coordonnées</a>{% endif %}
    {% include 'components/owner-shop-form.php' %}
</section>