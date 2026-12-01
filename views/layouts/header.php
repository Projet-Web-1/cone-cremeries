<!DOCTYPE html>
<html lang="fr-CA">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ title }} | Cône</title>
    <link rel="stylesheet" href="{{ asset }}/css/style.css">
</head>

<body>
    <header class="site-header">
        <div class="header-container">
            <!-- Logo à gauche -->
            <a href="{{ base }}/" class="brand-logo" aria-label="Accueil Retro Ice Cream"> <img class="logo-img" src="/public/assets/images/logos/retro-entete-clair.svg" alt="Logo Principal"></a>

            <!-- Bouton thème + Hamburger (mobile only) -->
            <button type="button" id="theme-toggle" class="btn-icon" aria-label="Changer le thème">
                <img src="/public/assets/icons/header/Light-Sun.svg" alt="">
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
                <a href="/login" class="btn btn-outline">Se connecter</a>
                <a href="/register" class="btn btn-primary">Créer un compte</a>
            </nav>
        </div>
        <div class="header-wave" aria-hidden="true"></div>
    </header>
    <main>