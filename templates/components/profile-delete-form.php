{# Affiche la confirmation et envoie la demande de suppression du compte. #}
<section class="profile-settings__section" aria-labelledby="profile-delete-title">
    <h2 id="profile-delete-title">Suppression du compte</h2>

    <div class="profile-settings__panel profile-settings__delete">

        <details{% if deleteError is defined %} open{% endif %}>
            <summary class="btn profile-settings__danger profile-settings__delete-toggle">
                <span class="profile-settings__delete-label">Supprimer mon compte</span>
                <span class="profile-settings__close-label">Fermer la confirmation</span>
            </summary>

            <form method="post"
                action="{{ base }}/mon-profil/supprimer"
                class="profile-edit-form profile-settings__confirmation"
                aria-labelledby="profile-delete-confirm-title">
                <h3 id="profile-delete-confirm-title">Supprimer mon compte ?</h3>
                <p>Cette action est définitive.</p>

                <input type="hidden" name="csrf_token" value="{{ csrfToken }}">

                {% if deleteError is defined %}
                <p role="alert">{{ deleteError }}</p>
                {% endif %}

                <div class="profile-edit-form__field">
                    <label for="profile-delete-password">Mot de passe actuel</label>
                    <div class="profile-settings__password password-control">
                        <input type="password" id="profile-delete-password"
                            name="current_password" autocomplete="current-password" required>
                        {% include 'components/password-eye.php' with { field_id: 'profile-delete-password', eye_label: 'Afficher le mot de passe actuel' } only %}
                    </div>

                </div>

                <div class="profile-settings__delete-actions">
                    <a href="{{ base }}/mon-profil/modifier" class="btn btn-outline">Annuler</a>
                    <button type="submit" class="btn profile-settings__danger">
                        Supprimer mon compte
                    </button>
                </div>
            </form>
            </details>
    </div>
</section>