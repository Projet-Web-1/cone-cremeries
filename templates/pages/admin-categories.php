<section class="admin-users admin-categories" aria-labelledby="admin-categories-title" data-async-root="admin-categories">
    <a href="{{ base }}/admin/cremeries" class="btn btn-outline">
        ← Retour aux crèmeries
    </a>

    <h1 id="admin-categories-title">Catégories des crèmeries</h1>
    <p>Catégories de recherche des établissements (gelato, sorbet…). Les catégories de produits sont gérées séparément par chaque crèmerie.</p>

    {% if message %}
    <p role="status" data-toast-success>{{ message }}</p>
    {% endif %}

    <div class="admin-categories__layout">
        <div class="admin-users__table-wrap">
            <table aria-labelledby="admin-categories-title">
                <thead>
                    <tr>
                        <th scope="col">Nom</th>
                        <th scope="col">Identifiant URL</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    {% for category in categories %}
                    {% set editing = editingId == category.id %}

                    <tr>
                        <th scope="row">{{ category.name }}</th>
                        <td>{{ category.slug }}</td>
                        <td>
                            <div class="admin-categories__actions">
                                <details data-category-dialog{% if editing %} open{% endif %}>
                                    <summary class="btn btn-outline"
                                        aria-label="Modifier {{ category.name }}">
                                        Modifier
                                    </summary>

                                    <form method="post" data-async-form="all"
                                        action="{{ base }}/admin/categories/{{ category.id }}/modifier">
                                        <h2 id="category-edit-title-{{ category.id }}">
                                            Modifier {{ category.name }}
                                        </h2>

                                        {% if editing and error %}
                                        <p role="alert" data-async-error>{{ error }}</p>
                                        {% endif %}

                                        <input type="hidden" name="csrf_token" value="{{ csrfToken }}">

                                        <label>
                                            Nom
                                            <input type="text" name="name" maxlength="100"
                                                value="{{ editing ? values.name : category.name }}" required>
                                        </label>

                                        <label>
                                            Identifiant URL (facultatif)
                                            <input type="text" name="slug" maxlength="100"
                                                pattern="[a-z0-9]+(?:-[a-z0-9]+)*"
                                                value="{{ editing ? values.slug : category.slug }}" title="Minuscules, chiffres et tirets uniquement. Ex. creme-glacee">
                                        </label>

                                        <button type="submit" class="btn btn-primary">Enregistrer</button>
                                    </form>
                                </details>

                                <details data-category-dialog>
                                    <summary class="btn btn-outline"
                                        aria-label="Supprimer {{ category.name }}">
                                        Supprimer
                                    </summary>

                                    <form method="post" data-async-form="all"
                                        action="{{ base }}/admin/categories/{{ category.id }}/supprimer">
                                        <h2 id="category-delete-title-{{ category.id }}">
                                            Supprimer {{ category.name }} ?
                                        </h2>

                                        <p>Cette catégorie sera aussi retirée des crèmeries qui l'utilisent.</p>

                                        <input type="hidden" name="csrf_token" value="{{ csrfToken }}">

                                        <button type="submit" class="btn btn-primary">
                                            Confirmer la suppression
                                        </button>
                                    </form>
                                </details>
                            </div>
                        </td>
                    </tr>
                    {% else %}
                    <tr>
                        <td colspan="3">Aucune catégorie.</td>
                    </tr>
                    {% endfor %}
                </tbody>
            </table>
        </div>

        <form method="post" data-async-form="all" action="{{ base }}/admin/categories"
            class="admin-categories__add" aria-labelledby="category-add-title">
            <h2 id="category-add-title">Ajouter une catégorie</h2>

            {% if editingId is null and error %}
            <p role="alert" data-async-error>{{ error }}</p>
            {% endif %}

            <input type="hidden" name="csrf_token" value="{{ csrfToken }}">

            <label>
                Nom
                <input type="text" name="name" maxlength="100"
                    value="{{ editingId is null ? values.name|default('') : '' }}" required>
            </label>

            <label>
                Identifiant URL (facultatif)
                <input type="text" name="slug" maxlength="100"
                    pattern="[a-z0-9]+(?:-[a-z0-9]+)*" placeholder="Généré automatiquement"
                    value="{{ editingId is null ? values.slug|default('') : '' }}" title="Laisse vide pour générer automatiquement depuis le nom.">
            </label>

            <button type="submit" class="btn btn-primary">Ajouter</button>
        </form>
    </div>
</section>

<script type="module" src="{{ asset }}/js/admin-categories.js"></script>
<script type="module" src="{{ asset }}/js/async-forms.js"></script>
