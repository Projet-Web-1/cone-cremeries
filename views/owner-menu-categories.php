{{ include('layouts/header.php', { title: 'Catégories du menu' }) }}
<section class="owner-shop-create menu-category-settings catalog-management" aria-labelledby="menu-category-title" data-async-root="categories">
    <div class="catalog-actions">
        <a class="btn btn-outline" href="{{ base }}/mes-cremeries/{{ shop.id }}/modifier">← Modifier la crèmerie</a>
        <a class="btn btn-outline" href="{{ base }}/mes-cremeries/{{ shop.id }}/produits">Gérer les produits et options</a>
        <a class="btn btn-outline" href="{{ base }}/shops/{{ shop.id }}/menu">Voir le menu public</a>
    </div>
    <h1 id="menu-category-title">Catégories du menu</h1>
    <p>{{ shop.name }} — classe les produits de cette crèmerie. Ces catégories sont indépendantes des catégories de recherche choisies sur sa fiche.</p>
    {% if error %}<p role="alert" data-async-error>{{ error }}</p>{% endif %}
    <div class="catalog-add-panel">
        <h2>Nouvelle catégorie</h2>
        <form method="post" class="owner-shop-form" action="{{ base }}/mes-cremeries/{{ shop.id }}/categories-menu" data-async-form="list" data-category-create>
            <input type="hidden" name="csrf_token" value="{{ csrfToken }}">
            <label for="menu-category-new">Nom</label><input id="menu-category-new" name="name" maxlength="100" required>
            <button class="btn btn-primary" type="submit" name="action" value="create">Ajouter</button>
        </form>
    </div>
    <div data-async-part="list">
    <h2>Catégories enregistrées ({{ menuCategories|length }})</h2>
    {% for category in menuCategories %}
    <details class="catalog-editor">
        <summary class="catalog-option-summary"><strong>{{ category.name }}</strong><span>{{ category.is_active ? 'Visible' : 'Masquée' }}</span><span class="catalog-edit-label">Modifier</span></summary>
        <form method="post" class="owner-shop-form" action="{{ base }}/mes-cremeries/{{ shop.id }}/categories-menu" data-async-form="list">
            <input type="hidden" name="csrf_token" value="{{ csrfToken }}">
            <input type="hidden" name="category_id" value="{{ category.id }}">
            <label for="menu-category-{{ category.id }}">Nom</label><input id="menu-category-{{ category.id }}" name="name" value="{{ category.name }}" maxlength="100" required>
            <label for="menu-active-{{ category.id }}">Visibilité</label><select id="menu-active-{{ category.id }}" name="is_active"><option value="1" {% if category.is_active %}selected{% endif %}>Visible</option><option value="0" {% if not category.is_active %}selected{% endif %}>Masquée</option></select>
            <div class="catalog-actions catalog-form-actions">
                <button class="btn btn-primary" type="submit" name="action" value="update">Enregistrer</button>
                <button class="btn btn-danger" type="submit" name="action" value="delete" formnovalidate data-confirm="Supprimer cette catégorie vide ?">Supprimer (si vide)</button>
            </div>
        </form>
    </details>
    {% else %}<p>Aucune catégorie de menu.</p>{% endfor %}
    </div>
</section>
<script type="module" src="{{ asset }}/js/async-forms.js"></script>
{{ include('layouts/footer.php') }}
