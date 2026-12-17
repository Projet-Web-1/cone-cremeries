<!DOCTYPE html>
<html lang="fr-CA">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ title }} | Cône</title>
    <link rel="stylesheet" href="{{ asset }}/css/style.css">
    <script type="module" src="{{ asset }}/js/theme.js"></script>

</head>

<body{% if activeMenu == 'home' %} class="page-home"{% endif %}>
    <a class="skip-link" href="#main-content">Aller au contenu</a>
    <header class="site-header">
        <div class="header-container">
            <!-- Logo à gauche -->
            <a href="{{ base }}/" class="brand-logo" aria-label="Accueil Retro Ice Cream"{% if activeMenu == 'home' %} aria-current="page"{% endif %}>
                <img
                    class="logo-img"
                    src="{{ asset }}/assets/images/logos/retro-entete-clair.svg"
                    data-theme-src-light="{{ asset }}/assets/images/logos/retro-entete-clair.svg"
                    data-theme-src-dark="{{ asset }}/assets/images/logos/retro-entete-sombre.svg"
                    alt="Retro Ice Cream"></a>
            <!-- Toggle hamburger menu (mobile only) -->
            <input type="checkbox" class="menu-checkbox" id="menu-checkbox" aria-label="Menu">
            <label for="menu-checkbox" class="menu-toggle">
                <span></span>
                <span></span>
                <span></span>
            </label>
            <!-- Navigation -->
            <nav class="header-actions" aria-label="Navigation principale">
                {% if isAuthenticated %}
                {% if currentUser.role in ['customer', 'owner'] %}
                <a href="{{ base }}/account/orders" class="btn {{ activeMenu == 'orders' ? 'btn-primary' : 'btn-outline' }}"{% if activeMenu == 'orders' %} aria-current="location"{% endif %}>Mes commandes</a>
                {% endif %}
                <a href="{{ base }}/mes-favoris" class="btn {{ activeMenu == 'favorites' ? 'btn-primary' : 'btn-outline' }}"{% if activeMenu == 'favorites' %} aria-current="location"{% endif %}>Mes favoris</a>
                <a href="{{ base }}/mon-profil" class="btn {{ activeMenu == 'profile' ? 'btn-primary' : 'btn-outline' }}"{% if activeMenu == 'profile' %} aria-current="location"{% endif %}>
                    Mon profil
                </a>

                <form method="post" action="{{ base }}/se-deconnecter">
                    <input type="hidden" name="csrf_token" value="{{ logoutCsrfToken }}">
                    <button type="submit" class="btn btn-outline">Se déconnecter</button>
                </form>
                {% else %}
                <a href="{{ base }}/se-connecter" class="btn {{ activeMenu == 'login' ? 'btn-primary' : 'btn-outline' }}"{% if activeMenu == 'login' %} aria-current="location"{% endif %}>
                    Se connecter
                </a>
                <a href="{{ base }}/creer-un-compte" class="btn {{ activeMenu == 'login' ? 'btn-outline' : 'btn-primary' }}"{% if activeMenu == 'register' %} aria-current="location"{% endif %}>
                    Créer un compte
                </a>
                {% endif %}
            </nav>
            {% if isAuthenticated and currentUser.role in ['customer', 'owner'] %}
            <a href="{{ base }}/panier" data-cart-trigger class="btn header-cart {{ activeMenu == 'cart' ? 'btn-primary' : 'btn-outline' }}"{% if activeMenu == 'cart' %} aria-current="page"{% endif %}>
                <svg viewBox="0 0 24 24" width="21" height="21" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 4h2l2.2 10h11.7l2-7H6"/><circle cx="9" cy="19" r="1.3"/><circle cx="18" cy="19" r="1.3"/></svg>
                <span>Panier</span><span class="header-cart__count" data-cart-count aria-label="{{ cartCount }} articles">{{ cartCount }}</span>
            </a>
            {% endif %}
            <!-- Thème -->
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
        </div>
        <div class="header-wave" aria-hidden="true"></div>
    </header>
    <main id="main-content">