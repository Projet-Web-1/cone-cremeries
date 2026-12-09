{{ include('layouts/header.php', { title: 'Administration des utilisateurs' }) }}

<section aria-labelledby="admin-users-title" class="admin-users">
    <h1 id="admin-users-title">Utilisateurs</h1>
    {% if adminUsersError %}
    <p role="alert">{{ adminUsersError }}</p>
    {% endif %}

    <div class="admin-users__table-wrap">
        <table>
            <thead>
                <tr>
                    <th scope="col">Nom</th>
                    <th scope="col">Courriel</th>
                    <th scope="col">Rôle</th>
                    <th scope="col">Statut</th>
                    <th scope="col">Actions</th>
                </tr>
            </thead>
            <tbody>
                {% for user in users %}
                <tr>
                    <td>{{ user.first_name }} {{ user.last_name }}</td>
                    <td>{{ user.email }}</td>
                    {% set formId = 'admin-user-' ~ user.id %}
                    {% set isOwnAccount = user.id == adminId %}

                    <td>
                        <select name="role" form="{{ formId }}"
                            aria-label="Rôle de {{ user.first_name }} {{ user.last_name }}"
                            {% if isOwnAccount %}disabled{% endif %}>
                            {% for role, label in roles %}
                            <option value="{{ role }}" {% if user.role == role %} selected{% endif %}>
                                {{ label }}
                            </option>
                            {% endfor %}
                        </select>
                    </td>

                    <td>
                        <select name="status" form="{{ formId }}"
                            aria-label="Statut de {{ user.first_name }} {{ user.last_name }}"
                            {% if isOwnAccount %}disabled{% endif %}>
                            {% for status, label in statusOptions %}
                            <option value="{{ status }}" {% if user.status == status %} selected{% endif %}>
                                {{ label }}
                            </option>
                            {% endfor %}
                        </select>
                    </td>

                    <td>
                        {% if isOwnAccount %}
                        Ton compte
                        {% else %}
                        <form id="{{ formId }}" method="post"
                            action="{{ base }}/admin/utilisateurs/{{ user.id }}">
                            <input type="hidden" name="csrf_token" value="{{ csrfToken }}">
                            <button type="submit" class="btn btn-outline">Enregistrer</button>
                        </form>
                        {% endif %}
                    </td>
                </tr>
                {% else %}
                <tr>
                    <td colspan="5">Aucun utilisateur.</td>
                </tr>
                {% endfor %}
            </tbody>
        </table>
    </div>
</section>

{{ include('layouts/footer.php') }}