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
                    <th scope="col">Mot de passe</th>
                    <th scope="col">Actions</th>
                </tr>
            </thead>
            <tbody>
                {% for user in users %}
                {% set formId = 'admin-user-' ~ user.id %}
                {% set isOwnAccount = user.id == adminId %}

                <tr>
                    <td>{{ user.first_name }} {{ user.last_name }}</td>
                    <td>{{ user.email }}</td>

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
                        {% set dialogId = 'password-reset-' ~ user.id %}

                        <button type="button"
                            class="btn btn-outline"
                            commandfor="{{ dialogId }}"
                            command="show-modal"
                            aria-label="Réinitialiser le mot de passe de {{ user.first_name }} {{ user.last_name }}">
                            Réinitialiser
                        </button>

                        <dialog id="{{ dialogId }}"
                            class="admin-password-dialog"
                            aria-labelledby="{{ dialogId }}-title">
                            <h2 id="{{ dialogId }}-title">Réinitialiser le mot de passe</h2>
                            <p>{{ user.first_name }} {{ user.last_name }} · {{ user.email }}</p>

                            <form method="post"
                                action="{{ base }}/admin/utilisateurs/{{ user.id }}/mot-de-passe">
                                <input type="hidden" name="csrf_token" value="{{ csrfToken }}">

                                <label>
                                    Ton mot de passe administrateur
                                    <input type="password" name="admin_password"
                                        autocomplete="current-password" required>
                                </label>

                                <label>
                                    Nouveau mot de passe du compte
                                    <input type="password" name="new_password"
                                        autocomplete="new-password" required>
                                </label>

                                <label>
                                    Confirmer le nouveau mot de passe
                                    <input type="password" name="password_confirmation"
                                        autocomplete="new-password" required>
                                </label>

                                <div class="admin-password-dialog__actions">
                                    <button type="button" class="btn btn-outline"
                                        commandfor="{{ dialogId }}" command="close">
                                        Annuler
                                    </button>
                                    <button type="submit" class="btn btn-primary">
                                        Réinitialiser le mot de passe
                                    </button>
                                </div>
                            </form>
                        </dialog>
                    </td>


                    <td>
                        {% if isOwnAccount %}
                        <span>Ton compte</span>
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
                    <td colspan="6">Aucun utilisateur.</td>
                </tr>
                {% endfor %}
            </tbody>
        </table>
    </div>
</section>

{{ include('layouts/footer.php') }}