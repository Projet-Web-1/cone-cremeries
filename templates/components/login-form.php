{# Affiche le formulaire de connexion par courriel et mot de passe. #}
<form method="post" class="login-form">
    <input type="hidden" name="csrf_token" value="{{ csrfToken }}">

    <div class="login-form__field">
        <label for="login-email">Courriel</label>
        <input type="email" id="login-email" name="email"
            autocomplete="username" maxlength="255" required>
    </div>

    <div class="login-form__field">
        <label for="login-password">Mot de passe</label>
        <div class="password-control">
            <input type="password" id="login-password" name="password"
                autocomplete="current-password" required>
            <button type="button" class="password-control__toggle" data-password-toggle="login-password" aria-label="Afficher le mot de passe" hidden>
                <svg class="password-control__eye" viewBox="0 0 28 28" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                    <path d="M2 14Q14 0 26 14Q14 28 2 14Z"/>
                    <circle cx="14" cy="14" r="5.2" stroke-width="1.2"/>
                    <circle class="password-control__pupil" cx="14" cy="14" r="3.5" fill="currentColor" stroke="none"/>
                    <circle cx="12.8" cy="12.6" r="1" fill="var(--color-surface)" stroke="none"/>
                    <path class="password-control__slash" d="M4 4L24 24" stroke="var(--color-surface)" stroke-width="4"/>
                    <path class="password-control__slash" d="M4 4L24 24"/>
                </svg>
            </button>
        </div>
    </div>
    {% if loginError is defined %}
    <p role="alert">{{ loginError }}</p>
    {% endif %}
    <button type="submit" class="btn btn-primary">Se connecter</button>

    <p>Pas encore de compte ?
        <a href="{{ base }}/creer-un-compte">Créer un compte</a>
    </p>
</form>