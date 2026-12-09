<section class="admin-users" aria-labelledby="admin-shops-title">
    <h1 id="admin-shops-title">Crèmeries</h1>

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
                    <td>{{ shop.owner_first_name }} {{ shop.owner_last_name }}</td>
                    <td>{{ shop.deleted_at is null ? 'Active' : 'Archivée' }}</td>
                    <td>
                        <a href="{{ base }}/mes-cremeries/{{ shop.id }}/modifier"
                            class="btn btn-outline"
                            aria-label="Modifier {{ shop.name }}">
                            Modifier
                        </a>
                    </td>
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