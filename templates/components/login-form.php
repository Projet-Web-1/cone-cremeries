{# Affiche le formulaire de connexion par courriel et mot de passe. #}
<form method="post" class="login-form">
    <input type="hidden" name="csrf_token" value="{{ csrfToken }}">

    <div class="login-form__field">
        <label for="login-email">Courriel</label>
        <input type="email" id="login-email" name="email"
            autocomplete="username" required>
    </div>

    <div class="login-form__field">
        <label for="login-password">Mot de passe</label>
        <input type="password" id="login-password" name="password"
            autocomplete="current-password" required>
    </div>
    {% if loginError is defined %}
    <p role="alert">{{ loginError }}</p>
    {% endif %}
    <button type="submit" class="btn btn-primary">Se connecter</button>

    <p>Pas encore de compte ?
        <a href="{{ base }}/creer-un-compte">Créer un compte</a>
    </p>
</form>