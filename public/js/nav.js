main();

/**
 * Initialise le sélecteur de thème dans la navigation principale.
 *
 * @returns {void}
 */
function main() {
    const mainNavList = document.querySelector('header nav ul');

    if (!(mainNavList instanceof HTMLUListElement)) {
        return;
    }

    mainNavList.classList.add('main-nav'); // Utile pour le css
    const themeToggle = createThemeToggleButton();

    if (themeToggle === null) {
        return;
    }

    const { listElement, button, icon, themeStylesheet } = themeToggle;

    appendToggleElement(mainNavList, listElement, button, icon);
    // Chargement initial avant tout évènement
    const themeStateInitial = verifyCurrentThemes();
    const themeInitial = themeStateInitial.currentTheme;
    const isOsthemeInitial = themeStateInitial.isOs;
    // Application du themes
    applyCurrentTheme(
        themeInitial,
        isOsthemeInitial,
        icon,
        button,
        themeStylesheet,
    );
    // Évènement CLICK
    button.addEventListener('click', () => {
        // Vérifications et application du thèmes après le click
        const themeStateAfterEvent = verifyCurrentThemes();
        const themeAfterEvent = themeStateAfterEvent.currentTheme;
        const isOsThemeAfterEvent = themeStateAfterEvent.isOs;

        updateThemeToggle(
            icon,
            themeAfterEvent,
            isOsThemeAfterEvent,
            button,
            themeStylesheet,
        );
    });
    watchOsTheme(themeStylesheet);
}

/**
 * Crée les éléments nécessaires au sélecteur de thème.
 *
 * @returns {{
 *     listElement: HTMLLIElement,
 *     button: HTMLButtonElement,
 *     icon: HTMLImageElement,
 *     themeStylesheet: HTMLLinkElement
 * }|null} Les éléments du sélecteur de thème,
 * ou null si la feuille de style est introuvable.
 */
function createThemeToggleButton() {
    const listElement = document.createElement('li');
    listElement.classList.add('main-nav__list'); // Utile pour css

    const button = document.createElement('button');
    button.type = 'button';
    button.classList.add('main-nav__list_theme-toggle-btn'); // Utile pour css

    const icon = document.createElement('img');
    icon.classList.add('theme-toggle-icon');
    icon.alt = '';

    const themeStylesheet = document.querySelector('#theme-stylesheet'); // changement de stylesheet

    if (!(themeStylesheet instanceof HTMLLinkElement)) {
        return null;
    }
    return {
        listElement,
        button,
        icon,
        themeStylesheet,
    };
}

/**
 * Assemble le sélecteur de thème et l'ajoute à la navigation.
 *
 * @param {HTMLUListElement} mainNavList La liste de navigation principale.
 * @param {HTMLLIElement} listElement L'élément de liste du sélecteur.
 * @param {HTMLButtonElement} button Le bouton de changement de thème.
 * @param {HTMLImageElement} icon L'icône du bouton.
 * @returns {void}
 */
function appendToggleElement(mainNavList, listElement, button, icon) {
    button.append(icon);
    listElement.append(button);
    mainNavList.append(listElement);
}

/**
 * Détermine le thème actuel et si la préférence système est utilisée.
 *
 * @returns {{currentTheme: "light"|"dark", isOs: boolean}}
 * Le thème actuel et l'état de la préférence système.
 */
function verifyCurrentThemes() {
    const savedTheme = localStorage.getItem('themePreference');

    if (savedTheme === 'light' || savedTheme === 'dark') {
        return {
            currentTheme: savedTheme,
            isOs: false, // Thème systeme sauvegarder ?
        };
    }

    return {
        currentTheme: getOsTheme(),
        isOs: true, // Thème systeme sauvegarder ?
    };
}

/**
 * Récupère le thème préféré par le système.
 *
 * @returns {"light"|"dark"} Le thème préféré par le système.
 */
function getOsTheme() {
    const preferredOsTheme = window.matchMedia('(prefers-color-scheme: light)');
    return preferredOsTheme.matches ? 'light' : 'dark';
}

/**
 * Retourne le chemin de la feuille de style correspondant au thème.
 *
 * @param {"light"|"dark"} theme Le thème à utiliser.
 * @returns {string} Le chemin de la feuille de style.
 */
function getThemeStylesheetPath(theme) {
    return theme === 'light'
        ? '/static/css/light-theme.css'
        : '/static/css/dark-theme.css';
}

/**
 * Applique le thème actuel et met à jour le sélecteur de thème.
 *
 * @param {"light"|"dark"} theme Le thème à appliquer.
 * @param {boolean} isOsTheme Indique si la préférence système est utilisée.
 * @param {HTMLImageElement} icon L'icône du bouton.
 * @param {HTMLButtonElement} button Le bouton de changement de thème.
 * @param {HTMLLinkElement} themeStylesheet La feuille de style du thème.
 * @returns {void}
 */
function applyCurrentTheme(theme, isOsTheme, icon, button, themeStylesheet) {
    themeStylesheet.href = getThemeStylesheetPath(theme);

    if (isOsTheme) {
        icon.src = '/static/icons/theme/Os.svg';
        button.setAttribute('aria-label', 'Passer au thème clair');
        return;
    }

    switch (theme) {
        case 'light':
            icon.src = '/static/icons/theme/Light.svg';
            button.setAttribute('aria-label', 'Passer au thème sombre');
            break;

        case 'dark':
            icon.src = '/static/icons/theme/Dark.svg';
            button.setAttribute('aria-label', 'Passer au thème système');
            break;
    }
}

/**
 * Passe au prochain thème selon le cycle système → clair → sombre.
 *
 * @param {HTMLImageElement} icon L'icône du bouton.
 * @param {"light"|"dark"} theme Le thème actuellement appliqué.
 * @param {boolean} isOsTheme Indique si la préférence système est utilisée.
 * @param {HTMLButtonElement} button Le bouton de changement de thème.
 * @param {HTMLLinkElement} themeStylesheet La feuille de style du thème.
 * @returns {void}
 */
function updateThemeToggle(icon, theme, isOsTheme, button, themeStylesheet) {
    // SYSTEM → LIGHT
    if (isOsTheme) {
        setUserTheme('light', icon, button, themeStylesheet);

        // LIGHT → DARK
    } else if (theme === 'light') {
        setUserTheme('dark', icon, button, themeStylesheet);

        // DARK → SYSTEM
    } else {
        setSystemTheme(icon, button, themeStylesheet);
    }
}

/**
 * Met à jour le thème lorsque la préférence du système change.
 *
 * @param {HTMLLinkElement} themeStylesheet La feuille de style du thème.
 * @returns {void}
 */
function watchOsTheme(themeStylesheet) {
    const preferredOsTheme = window.matchMedia('(prefers-color-scheme: light)');

    preferredOsTheme.addEventListener('change', () => {
        const savedTheme = localStorage.getItem('themePreference');

        if (savedTheme !== 'light' && savedTheme !== 'dark') {
            const osTheme = getOsTheme();

            themeStylesheet.href = getThemeStylesheetPath(osTheme);
        }
    });
}

/**
 * Applique et sauvegarde le thème choisi par l'utilisateur.
 *
 * @param {"light"|"dark"} theme Le thème choisi.
 * @param {HTMLImageElement} icon L'icône du bouton.
 * @param {HTMLButtonElement} button Le bouton de changement de thème.
 * @param {HTMLLinkElement} themeStylesheet La feuille de style du thème.
 * @returns {void}
 */
function setUserTheme(theme, icon, button, themeStylesheet) {
    localStorage.setItem('themePreference', theme);

    themeStylesheet.href = getThemeStylesheetPath(theme);

    if (theme === 'light') {
        icon.src = '/static/icons/theme/Light.svg';
        button.setAttribute('aria-label', 'Passer au thème sombre');
    } else {
        icon.src = '/static/icons/theme/Dark.svg';
        button.setAttribute('aria-label', 'Passer au thème système');
    }

    document.dispatchEvent(new CustomEvent('themechange'));
}

/**
 * Active et sauvegarde le mode système.
 *
 * @param {HTMLImageElement} icon L'icône du bouton.
 * @param {HTMLButtonElement} button Le bouton de changement de thème.
 * @param {HTMLLinkElement} themeStylesheet La feuille de style du thème.
 * @returns {void}
 */
function setSystemTheme(icon, button, themeStylesheet) {
    const osTheme = getOsTheme();

    icon.src = '/static/icons/theme/Os.svg';
    themeStylesheet.href = getThemeStylesheetPath(osTheme);
    button.setAttribute('aria-label', 'Passer au thème clair');

    localStorage.setItem('themePreference', 'system');
    document.dispatchEvent(new CustomEvent('themechange'));
}
export {
    createThemeToggleButton,
    appendToggleElement,
    verifyCurrentThemes,
    getOsTheme,
    getThemeStylesheetPath,
    applyCurrentTheme,
    updateThemeToggle,
    watchOsTheme,
    setUserTheme,
    setSystemTheme,
};
