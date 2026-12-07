<form method="post" class="login-form">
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

    <button type="submit" class="btn btn-primary">Se connecter</button>

    <p>Pas encore de compte ?
        <a href="{{ base }}/creer-un-compte">Créer un compte</a>
    </p>
</form>