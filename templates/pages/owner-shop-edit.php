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

    <a href="{{ base }}/mes-cremeries/{{ formShop.id }}/categories-menu" class="btn btn-outline">Gérer les catégories du menu</a>

    {% include 'components/owner-shop-form.php' %}
</section>