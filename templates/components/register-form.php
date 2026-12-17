<form method="post" class="register-form" data-password-api="{{ base }}/api/account/password/validate">
    <input type="hidden" name="csrf_token" value="{{ csrfToken }}">
    <div class="register-form__names">
        <div class="register-form__field">
            <label for="first_name">Prénom</label>
            <input type="text" id="first_name" name="first_name"
                autocomplete="given-name" maxlength="100" required>
        </div>

        <div class="register-form__field">
            <label for="last_name">Nom</label>
            <input type="text" id="last_name" name="last_name"
                autocomplete="family-name" maxlength="100" required>
        </div>
    </div>

    <div class="register-form__field">
        <label for="email">Courriel</label>
        <input type="email" id="email" name="email"
            autocomplete="username" maxlength="255" required>
    </div>

    <div class="register-form__field">
        <label for="password_hash">Mot de passe</label>
        <div class="register-form__password password-control">
            <input type="password" id="password_hash" name="password_hash"
                autocomplete="new-password" minlength="8"
                aria-describedby="requirementsPanel" required>
            {% include 'components/password-eye.php' with { field_id: 'password_hash', eye_label: 'Afficher le mot de passe' } only %}
        </div>

        <ul id="requirementsPanel" class="register-form__requirements">
            <li id="minLengthRequirement">8 caractères minimum</li>
            <li id="lowercaseRequirement">Une lettre minuscule</li>
            <li id="uppercaseRequirement">Une lettre majuscule</li>
            <li id="digitRequirement">Un chiffre</li>
            <li id="symbolRequirement">Un symbole (!@#$%?&amp;*())</li>
        </ul>
    </div>

    <div class="register-form__field">
        <label for="password-confirmation">Confirmer le mot de passe</label>
        <div class="register-form__password password-control">
            <input type="password" id="password-confirmation"
                name="password_confirmation" autocomplete="new-password"
                aria-describedby="password-match-status" required>
            {% include 'components/password-eye.php' with { field_id: 'password-confirmation', eye_label: 'Afficher la confirmation du mot de passe' } only %}
        </div>
        <p id="password-match-status" class="register-form__match" role="status"></p>
    </div>
    {% if registerError is defined %}
    <p role="alert">{{ registerError }}</p>
    {% endif %}
    <button type="submit" class="btn btn-primary register-form__submit">
        Créer un compte
    </button>

    <p class="register-form__login">
        Déjà un compte ? <a href="{{ base }}/se-connecter">Se connecter</a>
    </p>
</form>