main();

/**
 * Prépare le sélecteur de thème pour que l’utilisateur puisse suivre l’apparence de son système ou choisir le mode clair ou sombre.
 *
 * @returns {void}
 */
function main() {
    const button = document.querySelector('#theme-toggle');
    const icon = button?.querySelector('img');

    if (!button || !icon) {
        return;
    }

    const systemTheme = window.matchMedia('(prefers-color-scheme: dark)');
    const storageKey = 'themePreference';
    const nextMode = {
        system: 'light',
        light: 'dark',
        dark: 'system',
    };

    let mode = readSavedMode(storageKey);

    button.addEventListener('click', () => {
        mode = nextMode[mode];
        saveMode(storageKey, mode);
        applyTheme(mode, systemTheme.matches, button, icon);
    });

    systemTheme.addEventListener('change', () => {
        if (mode === 'system') {
            applyTheme(mode, systemTheme.matches, button, icon);
        }
    });

    applyTheme(mode, systemTheme.matches, button, icon);
}

/**
 * Détermine le mode de thème à utiliser à l’ouverture de la page.
 *
 * @param {string} storageKey - Clé utilisée pour enregistrer la préférence.
 * @returns {'system'|'light'|'dark'} Le mode de thème à utiliser.
 */
function readSavedMode(storageKey) {
    try {
        const savedMode = localStorage.getItem(storageKey);

        if (savedMode === 'light' || savedMode === 'dark') {
            return savedMode;
        }
    } catch {
        // Si le stockage est indisponible, on suit le système.
    }

    return 'system';
}

/**
 * Mémorise le mode de thème choisi pour les prochaines visites, si le stockage local est disponible.
 *
 * @param {string} storageKey - Clé de la préférence de thème.
 * @param {'system'|'light'|'dark'} mode - Mode choisi par l’utilisateur.
 * @returns {void}
 */
function saveMode(storageKey, mode) {
    try {
        localStorage.setItem(storageKey, mode);
    } catch {
        // Le choix reste actif sur la page ouverte.
    }
}

/**
 * Applique la palette correspondant au mode choisi et met à jour le bouton de thème pour indiquer la prochaine action.
 *
 * @param {'system'|'light'|'dark'} mode - Mode de thème choisi.
 * @param {boolean} systemPrefersDark - Indique si le système préfère le thème sombre.
 * @param {HTMLButtonElement} button - Bouton qui permet de changer de mode.
 * @param {HTMLImageElement} icon - Icône qui représente le mode actif.
 * @returns {void}
 */
function applyTheme(mode, systemPrefersDark, button, icon) {
    const systemPalette = systemPrefersDark ? 'dark' : 'light';
    const theme = mode === 'system' ? systemPalette : mode;

    const icons = {
        system: systemPrefersDark
            ? button.dataset.iconSystemDark
            : button.dataset.iconSystemLight,
        light: button.dataset.iconLight,
        dark: button.dataset.iconDark,
    };

    const labels = {
        system: 'Passer au thème clair',
        light: 'Passer au thème sombre',
        dark: 'Suivre le thème du système',
    };

    document.documentElement.dataset.theme = theme;
    updateThemeImages(theme);
    const iconSrc = icons[mode];

    if (iconSrc) {
        icon.src = iconSrc;
    }
    button.setAttribute('aria-label', labels[mode]);

    document.dispatchEvent(
        new CustomEvent('themechange', { detail: { mode, theme } }),
    );
}

/**
 * Affiche la variante correspondant au thème actif pour les images
 * qui disposent d’une version claire et d’une version sombre.
 *
 * @param {'light'|'dark'} theme - Thème réellement affiché.
 * @returns {void}
 */
function updateThemeImages(theme) {
    const images = document.querySelectorAll(
        'img[data-theme-src-light][data-theme-src-dark]',
    );

    for (const image of images) {
        const src =
            theme === 'dark'
                ? image.dataset.themeSrcDark
                : image.dataset.themeSrcLight;

        if (src && image.getAttribute('src') !== src) {
            image.setAttribute('src', src);
        }
    }
}
