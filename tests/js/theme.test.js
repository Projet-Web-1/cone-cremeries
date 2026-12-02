// @vitest-environment jsdom
/**
 * Vérifie les comportements du sélecteur de thème de Cône.
 *
 * La suite couvre le cycle du bouton, le changement des variantes
 * d’images, le suivi du thème système et la reprise du choix enregistré.
 */
import { afterEach, expect, it, vi } from 'vitest';

afterEach(() => {
    localStorage.removeItem('themePreference');
    document.body.replaceChildren();
    delete document.documentElement.dataset.theme;
    vi.unstubAllGlobals();
    vi.resetModules();
});

it('passe du mode système au mode clair, sombre, puis système', async () => {
    localStorage.removeItem('themePreference');

    document.body.innerHTML = `
        <button
            id="theme-toggle"
            type="button"
            data-icon-system-dark="/icons/system-dark.svg"
            data-icon-light="/icons/light.svg"
            data-icon-dark="/icons/dark.svg"
        >
            <img alt="">
        </button>
    `;

    vi.stubGlobal('matchMedia', vi.fn(() => ({
        matches: true,
        addEventListener: vi.fn(),
    })));

    await import('../../public/js/theme.js');

    const button = document.querySelector('#theme-toggle');
    const html = document.documentElement;

    expect(html.dataset.theme).toBe('dark');
    expect(localStorage.getItem('themePreference')).toBeNull();

    button.click();
    expect(html.dataset.theme).toBe('light');
    expect(localStorage.getItem('themePreference')).toBe('light');

    button.click();
    expect(html.dataset.theme).toBe('dark');
    expect(localStorage.getItem('themePreference')).toBe('dark');

    button.click();
    expect(html.dataset.theme).toBe('dark');
    expect(localStorage.getItem('themePreference')).toBe('system');
});

it('change le logo selon le thème et conserve les images ordinaires', async () => {
    document.body.innerHTML = `
        <button id="theme-toggle" type="button"
            data-icon-system-light="/icons/system-light.svg"
            data-icon-light="/icons/light.svg"
            data-icon-dark="/icons/dark.svg">
            <img alt="">
        </button>

        <img id="logo" src="/logo-clair.svg"
            data-theme-src-light="/logo-clair.svg"
            data-theme-src-dark="/logo-sombre.svg"
            alt="Cône">

        <img id="photo" src="/cremerie.jpg" alt="Façade de la crèmerie">
    `;

    vi.stubGlobal('matchMedia', vi.fn(() => ({
        matches: false,
        addEventListener: vi.fn(),
    })));

    await import('../../public/js/theme.js');

    const button = document.querySelector('#theme-toggle');
    const logo = document.querySelector('#logo');
    const photo = document.querySelector('#photo');

    expect(logo.getAttribute('src')).toBe('/logo-clair.svg');

    button.click(); // Système → clair
    button.click(); // Clair → sombre

    expect(logo.getAttribute('src')).toBe('/logo-sombre.svg');
    expect(photo.getAttribute('src')).toBe('/cremerie.jpg');

    button.click(); // Sombre → système clair

    expect(logo.getAttribute('src')).toBe('/logo-clair.svg');
});

it('suit le système jusquà ce que lutilisateur choisisse un thème', async () => {
    document.body.innerHTML = `
        <button id="theme-toggle" type="button"
            data-icon-system-light="/icons/system-light.svg"
            data-icon-system-dark="/icons/system-dark.svg"
            data-icon-light="/icons/light.svg"
            data-icon-dark="/icons/dark.svg">
            <img alt="">
        </button>
    `;

    const systemTheme = new window.EventTarget();
    systemTheme.matches = false;
    vi.stubGlobal('matchMedia', vi.fn(() => systemTheme));

    await import('../../public/js/theme.js');

    const button = document.querySelector('#theme-toggle');
    const html = document.documentElement;

    expect(html.dataset.theme).toBe('light');

    systemTheme.matches = true;
    systemTheme.dispatchEvent(new window.Event('change'));

    expect(html.dataset.theme).toBe('dark');

    button.click(); // Système → clair
    button.click(); // Clair → sombre

    systemTheme.matches = false;
    systemTheme.dispatchEvent(new window.Event('change'));

    expect(html.dataset.theme).toBe('dark');
});

it('reprend le thème sombre enregistré même si le système est en clair', async () => {
    localStorage.setItem('themePreference', 'dark');

    document.body.innerHTML = `
        <button id="theme-toggle" type="button"
            data-icon-system-light="/icons/system-light.svg"
            data-icon-dark="/icons/dark.svg">
            <img alt="">
        </button>
    `;

    vi.stubGlobal('matchMedia', vi.fn(() => ({
        matches: false,
        addEventListener: vi.fn(),
    })));

    await import('../../public/js/theme.js');

    expect(document.documentElement.dataset.theme).toBe('dark');
});