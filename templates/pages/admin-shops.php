<section class="admin-users" data-admin-list aria-labelledby="admin-shops-title">
    <h1 id="admin-shops-title">Crèmeries</h1>

    <form class="admin-filter" method="get" action="{{ base }}/admin/cremeries">
        <label>Crèmerie, ville ou propriétaire <input type="search" name="q" value="{{ filters.q }}" maxlength="200"></label>
        <label>Statut
            <select name="status">
                <option value="">Tous</option>
                <option value="active" {{ filters.status == 'active' ? 'selected' : '' }}>Actives</option>
                <option value="archived" {{ filters.status == 'archived' ? 'selected' : '' }}>Archivées</option>
            </select>
        </label>
        {% if filters.owner_id %}
            <input type="hidden" name="owner_id" value="{{ filters.owner_id }}">
        {% endif %}
        <button class="btn btn-primary" type="submit">Filtrer</button>
        <a class="btn btn-outline" href="{{ base }}/admin/cremeries">Toutes les crèmeries</a>
    </form>
    {% if filters.owner_id %}
    <p>Crèmeries du propriétaire sélectionné · <a href="{{ base }}/admin/utilisateurs?role=owner">Retour aux propriétaires</a></p>
    {% endif %}
    {% include 'components/admin-pagination.php' %}
    <div class="admin-users__table-wrap">
        <table>
            <thead>
                <tr>
                    <th scope="col">Crèmerie</th>
                    <th scope="col">Ville</th>
                    <th scope="col">Propriétaire</th>
                    <th scope="col">Statut</th>
                    <th scope="col">Actions</th>
                </tr>
            </thead>
            <tbody>
                {% for shop in shops %}
                <tr>
                    <td>{{ shop.name }}</td>
                    <td>{{ shop.city }}</td>
                    <td>{{ shop.owner_first_name }} {{ shop.owner_last_name }}<br>{{ shop.owner_email }}</td>
                    <td>{{ shop.deleted_at is null ? 'Active' : 'Archivée' }}</td>
                    <td><div class="admin-shop-actions">
                        <a href="{{ base }}/mes-cremeries/{{ shop.id }}/modifier"
                            class="btn btn-outline"
                            aria-label="Modifier {{ shop.name }}">
                            Modifier
                        </a>
                        <a class="btn btn-outline" href="{{ base }}/mes-cremeries/{{ shop.id }}/commandes">Commandes</a>
                        {% if shop.deleted_at is not null %}
                        <form method="post" action="{{ base }}/mes-cremeries/{{ shop.id }}/restaurer">
                            <input type="hidden" name="csrf_token" value="{{ restoreCsrfToken }}">
                            <button type="submit" class="btn btn-primary">Restaurer</button>
                        </form>
                        {% endif %}
                    </div></td>
                </tr>
                {% else %}
                <tr>
                    <td colspan="5">Aucune crèmerie.</td>
                </tr>
                {% endfor %}
            </tbody>
        </table>
    </div>
</section>
<script type="module" src="{{ asset }}/js/admin-filters.js"></script>
