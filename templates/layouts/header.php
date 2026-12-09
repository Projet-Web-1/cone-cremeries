<!DOCTYPE html>
<html lang="fr-CA">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ title }} | Cône</title>
    <link rel="stylesheet" href="{{ asset }}/css/style.css">
    <script type="module" src="{{ asset }}/js/theme.js"></script>

</head>

<body>
    <header class="site-header">
        <div class="header-container">
            <!-- Logo à gauche -->
            <a href="{{ base }}/" class="brand-logo" aria-label="Accueil Retro Ice Cream">
                <img
                    class="logo-img"
                    src="{{ asset }}/assets/images/logos/retro-entete-clair.svg"
                    data-theme-src-light="{{ asset }}/assets/images/logos/retro-entete-clair.svg"
                    data-theme-src-dark="{{ asset }}/assets/images/logos/retro-entete-sombre.svg"
                    alt="Logo Principal"></a>

            <!-- Bouton thème + Hamburger (mobile only) -->
            <button
                type="button"
                id="theme-toggle"
                class="btn-icon"
                aria-label="Passer au thème clair"
                data-icon-light="{{ asset }}/assets/icons/header/Light-Sun.svg"
                data-icon-dark="{{ asset }}/assets/icons/header/Dark-Moon.svg"
                data-icon-system-light="{{ asset }}/assets/icons/header/Light-monitor.svg"
                data-icon-system-dark="{{ asset }}/assets/icons/header/Dark-monitor.svg">

                <img src="{{ asset }}/assets/icons/header/Light-Sun.svg" alt="">
            </button>

            <!-- Toggle hamburger menu (mobile only) -->
            <input type="checkbox" class="menu-checkbox" id="menu-checkbox" aria-label="Menu">
            <label for="menu-checkbox" class="menu-toggle">
                <span></span>
                <span></span>
                <span></span>
            </label>

            <!-- Navigation -->
            <nav class="header-actions" aria-label="Navigation principale">
                {% if isOwner %}
                <a href="{{ base }}/mes-cremeries" class="btn btn-outline">
                    Mes crèmeries
                </a>
                {% endif %}
                {% if currentUser.role == 'admin' %}
                <a href="{{ base }}/admin/utilisateurs" class="btn btn-outline">
                    Gérer les utilisateurs
                </a>
                <a href="{{ base }}/admin/cremeries" class="btn btn-outline">
                    Gérer les crèmeries
                </a>
                {% endif %}
                {% if isAuthenticated %}
                {% if currentUser.role == 'customer' %}
                <a href="{{ base }}/account/orders" class="btn btn-outline">Mes commandes</a>
                {% endif %}
                <a href="{{ base }}/mes-favoris" class="btn btn-outline">Mes favoris</a>
                <a href="{{ base }}/mon-profil" class="btn btn-primary">
                    Mon profil
                </a>

                <form method="post" action="{{ base }}/se-deconnecter">
                    <input type="hidden" name="csrf_token" value="{{ logoutCsrfToken }}">
                    <button type="submit" class="btn btn-outline">Se déconnecter</button>
                </form>
                {% else %}
                <a href="{{ base }}/se-connecter" class="btn btn-outline">
                    Se connecter
                </a>
                <a href="{{ base }}/creer-un-compte" class="btn btn-primary">
                    Créer un compte
                </a>
                {% endif %}
            </nav>
        </div>
        <div class="header-wave" aria-hidden="true"></div>
    </header>
    <main>