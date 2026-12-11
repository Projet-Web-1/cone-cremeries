{# Affiche et envoie le formulaire de changement de mot de passe. #}
<section class="profile-settings__section" aria-labelledby="profile-settings-title">
    <h2 id="profile-settings-title">Paramètres</h2>

    <form method="post"
        action="{{ base }}/mon-profil/mot-de-passe"
        class="profile-edit-form profile-settings__panel" data-password-api="{{ base }}/api/account/password/validate" data-password-field="new_password"
        aria-labelledby="profile-password-title">
        <h3 id="profile-password-title">Modifier le mot de passe</h3>

        <input type="hidden" name="csrf_token" value="{{ csrfToken }}">

        <div class="profile-edit-form__field">
            <label for="settings-current-password">Mot de passe actuel</label>
            <div class="profile-settings__password password-control">
                <input type="password" id="settings-current-password"
                    name="current_password" autocomplete="current-password" required>
                {% include 'components/password-eye.php' with { field_id: 'settings-current-password', eye_label: 'Afficher le mot de passe actuel' } only %}
            </div>
        </div>

        <div class="profile-edit-form__field">
            <label for="password_hash">Nouveau mot de passe</label>
            <div class="profile-settings__password password-control">
                <input type="password" id="password_hash"
                    name="new_password" autocomplete="new-password"
                    minlength="8" aria-describedby="requirementsPanel" required>
                {% include 'components/password-eye.php' with { field_id: 'password_hash', eye_label: 'Afficher le nouveau mot de passe' } only %}
            </div>

            <ul id="requirementsPanel" class="register-form__requirements">
                <li id="minLengthRequirement">8 caractères minimum</li>
                <li id="lowercaseRequirement">Une lettre minuscule</li>
                <li id="uppercaseRequirement">Une lettre majuscule</li>
                <li id="digitRequirement">Un chiffre</li>
                <li id="symbolRequirement">Un symbole parmi !@#$%?&amp;*()</li>
            </ul>
        </div>

        <div class="profile-edit-form__field">
            <label for="password-confirmation">Confirmer le mot de passe</label>
            <div class="profile-settings__password password-control">
                <input type="password" id="password-confirmation"
                    name="password_confirmation" autocomplete="new-password"
                    aria-describedby="password-match-status" required>
                {% include 'components/password-eye.php' with { field_id: 'password-confirmation', eye_label: 'Afficher la confirmation du mot de passe' } only %}
            </div>

            <p id="password-match-status" class="register-form__match" role="status"></p>
        </div>
        {% if passwordError is defined %}
        <p role="alert">{{ passwordError }}</p>
        {% elseif passwordUpdated|default(false) %}
        <p role="status" data-toast-success>Ton mot de passe a été modifié.</p>
        {% endif %}

        <button type="submit" class="btn btn-primary">
            Enregistrer le mot de passe
        </button>
    </form>

</section>