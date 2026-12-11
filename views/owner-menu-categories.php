{{ include('layouts/header.php', { title: 'Catégories du menu' }) }}
<section class="owner-shop-create menu-category-settings" aria-labelledby="menu-category-title">
    <a class="btn btn-outline" href="{{ base }}/mes-cremeries/{{ shop.id }}/modifier">← Modifier la crèmerie</a>
    <h1 id="menu-category-title">Catégories du menu</h1>
    <p>{{ shop.name }} — catégories propres à cet établissement.</p>
    {% if error %}<p role="alert">{{ error }}</p>{% endif %}
    <form method="post" class="owner-shop-form" action="{{ base }}/mes-cremeries/{{ shop.id }}/categories-menu">
        <input type="hidden" name="csrf_token" value="{{ csrfToken }}">
        <label for="menu-category-new">Nouvelle catégorie</label>
        <input id="menu-category-new" name="name" maxlength="100" required>
        <button class="btn btn-primary" type="submit" name="action" value="create">Ajouter</button>
    </form>
    {% for category in menuCategories %}
    <form method="post" class="owner-shop-form" action="{{ base }}/mes-cremeries/{{ shop.id }}/categories-menu">
        <input type="hidden" name="csrf_token" value="{{ csrfToken }}">
        <input type="hidden" name="category_id" value="{{ category.id }}">
        <label for="menu-category-{{ category.id }}">Nom de la catégorie</label>
        <input id="menu-category-{{ category.id }}" name="name" value="{{ category.name }}" maxlength="100" required>
        <label>Visibilité <select name="is_active"><option value="1" {% if category.is_active %}selected{% endif %}>Visible</option><option value="0" {% if not category.is_active %}selected{% endif %}>Masquée</option></select></label>
        <div class="menu-category-settings__actions">
            <button class="btn btn-primary" type="submit" name="action" value="update">Enregistrer</button>
            <button class="btn btn-danger" type="submit" name="action" value="delete" formnovalidate>Supprimer (si vide)</button>
        </div>
    </form>
    {% else %}<p>Aucune catégorie de menu.</p>{% endfor %}
    <a class="btn btn-outline" href="{{ base }}/shops/{{ shop.id }}/menu">Voir le menu public</a>
</section>
{{ include('layouts/footer.php') }}
