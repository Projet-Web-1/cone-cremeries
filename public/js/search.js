// PW1-28 et PW1-29 : recherche asynchrone et historique du navigateur.
import { updateCities } from './cities.js';

const form = document.querySelector('.shop-filters__form');
const results = document.querySelector('.shop-card-container');
const status = document.querySelector('#shop-status');
const province = document.querySelector('#shop-province');
const city = document.querySelector('#shop-city');
let request;
let timer;
let navigation = 0;
let searchVersion = 0;
let pendingPosition;
const locationStatus = document.querySelector('#location-status');
const sortField = form?.elements.namedItem('sort');
const latitudeField = form?.elements.namedItem('latitude');
const longitudeField = form?.elements.namedItem('longitude');

function position() {
    if (!navigator.geolocation) return Promise.reject(new Error('Géolocalisation indisponible.'));
    if (!pendingPosition) {
        pendingPosition = new Promise((resolve, reject) => {
            navigator.geolocation.getCurrentPosition(
                ({coords}) => resolve([coords.latitude.toFixed(3), coords.longitude.toFixed(3)]),
                error => reject(error),
                {enableHighAccuracy: false, timeout: 8000, maximumAge: 300000}
            );
        }).finally(() => { pendingPosition = null; });
    }
    return pendingPosition;
}

function clearPosition() {
    if (latitudeField && longitudeField) {
        latitudeField.value = longitudeField.value = '';
        latitudeField.disabled = longitudeField.disabled = true;
    }
}


// textContent protège le contenu contre l'injection de HTML.
function element(tag, className = '', text = '') {
    const node = document.createElement(tag);
    node.className = className;
    node.textContent = text ?? '';
    return node;
}

// Même image de secours pour les cartes Twig et les résultats AJAX.
function useFallback(image) {
    if (image.dataset.fallbackUsed === 'true' || !image.dataset.fallbackSrc) return;
    image.dataset.fallbackUsed = 'true';
    image.alt = 'Illustration de crème glacée';
    image.src = image.dataset.fallbackSrc;
}

// Une image Twig peut avoir échoué avant le chargement du module.
for (const image of results?.querySelectorAll('img[data-fallback-src]') ?? []) {
    image.addEventListener('error', () => useFallback(image));
    if (image.complete && image.naturalWidth === 0) useFallback(image);
}

function card(shop) {
    const article = element('article', 'cremerie-card card-container');
    const href = form.dataset.shopUrl + encodeURIComponent(shop.id);
    const imageLink = element('a');
    imageLink.href = href;
    imageLink.setAttribute('aria-label', `Voir la fiche de ${shop.name}`);
    const image = element('img', 'cremerie-img');
    image.dataset.fallbackSrc = form.dataset.fallbackImage;
    image.alt = `Photo de ${shop.name}`;
    image.loading = 'lazy';
    image.addEventListener('error', () => useFallback(image));
    try {
        if (!shop.image?.url) throw new Error('Image absente');
        const path = shop.image.url.startsWith('/public/assets/') ? (form.dataset.base || '') + shop.image.url : shop.image.url;
        const url = new URL(path, location.href);
        if (!['https:', 'http:'].includes(url.protocol)) throw new Error('URL invalide');
        image.src = url.href;
    } catch {
        useFallback(image);
    }
    imageLink.append(image);
    const content = element('div', 'cremerie-card_content');
    const address = element('p', 'cremerie-card_location');
    const locality = [shop.address.city, shop.address.province_code ? '(' + shop.address.province_code + ')' : '', shop.address.postal_code].filter(Boolean).join(' ');
    const streetAddress = element('span', 'cremerie-card_address');
    streetAddress.append(document.createTextNode(shop.address.street ?? ''), element('br'), document.createTextNode(locality));
    address.append(
        element('span', 'cremerie-card_city', shop.address.city),
        streetAddress,
    );
    const rating =
        shop.review_count > 0
            ? `${Number(shop.average_rating).toFixed(1).replace('.', ',')}/5 (${shop.review_count} avis)`
            : 'Aucun avis';
    const ratingStatus = element('p', 'cremerie-card_review_status');
    if (shop.review_count > 0) {
        const stars = element('span', 'cremerie-card_stars');
        stars.setAttribute('aria-hidden', 'true');
        const roundedRating = Math.round(Number(shop.average_rating) * 2) / 2;
        for (let star = 1; star <= 5; star++) {
            const modifier = star <= roundedRating ? ' shop-review-star-display--full' : star - 0.5 <= roundedRating ? ' shop-review-star-display--half' : '';
            stars.append(element('span', 'shop-review-star-display' + modifier));
        }
        ratingStatus.append(stars);
    }
    ratingStatus.append(element('span', '', rating));
    const description = element('p', 'cremerie-card_description');
    description.append(element('span', '', shop.description));
    const link = element(
        'a',
        'btn btn-outline cremerie-card_link',
        'Voir la fiche',
    );
    link.href = href;
    link.setAttribute('aria-label', `Voir la fiche de ${shop.name}`);
    content.append(
        element('h3', 'cremerie-card_title', shop.name),
        address,
        ...(shop.distance_km !== null && shop.distance_km !== undefined
            ? [element('p', 'cremerie-card_distance', (shop.distance_approximate ? '≈ ' : '') + Number(shop.distance_km).toLocaleString('fr-CA', {minimumFractionDigits: 1, maximumFractionDigits: 1}) + ' km' + (shop.distance_approximate ? ' (centre-ville)' : ''))]
            : []),
        ratingStatus,
        description,
        link,
    );
    if (shop.is_owned) article.append(element('span', 'cremerie-card__owned', 'Ma crèmerie'));
    if ((shop.can_favorite || shop.is_favorite) && form.dataset.favoriteToken) {
        const favorite = element('form', 'cremerie-card__favorite');
        favorite.method = 'post';
        favorite.dataset.favoriteForm = '';
        favorite.dataset.owned = shop.is_owned ? '1' : '0';
        favorite.dataset.shopId = shop.id;
        favorite.dataset.favorite = shop.is_favorite ? '1' : '0';
        favorite.dataset.favoriteBase = href + '/favoris/';
        favorite.action = favorite.dataset.favoriteBase + (shop.is_favorite ? 'retirer' : 'ajouter');
        const token = document.createElement('input');
        token.type = 'hidden'; token.name = 'csrf_token'; token.value = form.dataset.favoriteToken;
        const button = element('button', 'btn btn-outline');
        button.type = 'submit';
        const label = shop.is_favorite ? 'Retirer des favoris' : 'Ajouter aux favoris';
        button.setAttribute('aria-label', label);
        button.setAttribute('aria-pressed', String(Boolean(shop.is_favorite)));
        const heart = document.createElement('img');
        heart.alt = ''; heart.width = heart.height = 20;
        heart.dataset.themeSrcLight = form.dataset.heartRoot + (shop.is_favorite ? 'heart_actif.svg' : 'heart_clair.svg');
        heart.dataset.themeSrcDark = form.dataset.heartRoot + (shop.is_favorite ? 'heart_actif.svg' : 'heart_sombre.svg');
        heart.src = document.documentElement.dataset.theme === 'dark' ? heart.dataset.themeSrcDark : heart.dataset.themeSrcLight;
        button.append(heart); favorite.append(token, button); article.append(favorite);
    }
    article.append(imageLink, content);
    return article;
}

// Annule une recherche obsolète avant de lancer la suivante.
function cancelSearch() {
    searchVersion++;
    clearTimeout(timer);
    request?.abort();
    request = null;
    results.setAttribute('aria-busy', 'false');
}

async function search(push = true, askPosition = true) {
    cancelSearch();
    const version = searchVersion;
    if (city.disabled) return;
    if (sortField?.value === 'proximity' && latitudeField && longitudeField) {
        if (!latitudeField.value || !longitudeField.value) {
            if (locationStatus) locationStatus.textContent = 'Localisation approximative en cours…';
            try {
                if (!askPosition) throw new Error('Position absente');
                const coords = await position();
                if (version !== searchVersion || sortField.value !== 'proximity') return;
                [latitudeField.value, longitudeField.value] = coords;
            } catch {
                if (version !== searchVersion || sortField.value !== 'proximity') return;
                sortField.value = 'name_asc';
                clearPosition();
                if (locationStatus) locationStatus.textContent = 'Position indisponible ou refusée. Tri par nom appliqué.';
            }
        }
        if (sortField.value === 'proximity') {
            latitudeField.disabled = longitudeField.disabled = false;
            if (locationStatus) locationStatus.textContent = 'Distances à vol d’oiseau. Les distances précédées de ≈ sont estimées au centre de la ville.';
        }
    } else {
        clearPosition();
        if (locationStatus) locationStatus.textContent = '';
    }
    if (version !== searchVersion) return;
    const current = new AbortController();
    request = current;
    const params = new URLSearchParams(new FormData(form));
    const api = new URL(form.dataset.storesUrl, location.href);
    api.search = params.toString();
    const page = new URL(form.action);
    page.search = params.toString();
    results.setAttribute('aria-busy', 'true');
    status.textContent = 'Recherche en cours…';
    try {
        const response = await fetch(api, { signal: current.signal });
        if (!response.ok) throw new Error(`HTTP ${response.status}`);
        const data = await response.json();
        if (!Array.isArray(data.shops)) throw new Error('Réponse invalide');
        if (request !== current) return;
        const fragment = document.createDocumentFragment();
        for (const shop of data.shops) fragment.append(card(shop));
        if (!data.shops.length)
            fragment.append(element('p', 'shop-results__empty', 'Aucune crèmerie trouvée.'));
        results.replaceChildren(fragment);
        status.textContent = `${data.shops.length} crèmerie${data.shops.length > 1 ? 's' : ''}`;
        if (sortField?.value === 'proximity' && data.shops.length && data.shops.every(shop => shop.distance_km === null)) {
            if (locationStatus) locationStatus.textContent = 'Aucune position géographique connue pour ces villes. Les résultats restent visibles par nom.';
        }
        if (push && page.href !== location.href)
            history.pushState(null, '', page);
    } catch (error) {
        if (request !== current || error.name === 'AbortError') return;
        status.textContent =
            'Recherche impossible. Réessaie avec le bouton Rechercher.';
        if (!push) results.replaceChildren();
        console.error(error);
    } finally {
        if (request === current) results.setAttribute('aria-busy', 'false');
    }
}

if (form && results && status && province && city) {
    const filterToggle = form.querySelector('[data-filter-toggle]');
    const filtersExtra = form.querySelector('#shop-filters-extra');
    const reset = form.querySelector('[data-filter-reset]');

    if (filterToggle && filtersExtra) {
        filterToggle.hidden = false;
        const mobile = window.matchMedia('(max-width: 55.99rem)');
        const setExpanded = expanded => {
            filtersExtra.classList.toggle('is-collapsed', !expanded);
            filterToggle.setAttribute('aria-expanded', String(expanded));
        };
        const hasFilters = () => Boolean(province.value || city.value || form.elements.namedItem('category_id').value || sortField.value !== 'name_asc');
        setExpanded(!mobile.matches || hasFilters());
        filterToggle.addEventListener('click', () => setExpanded(filterToggle.getAttribute('aria-expanded') !== 'true'));
        mobile.addEventListener('change', () => setExpanded(!mobile.matches || hasFilters()));
    }

    reset?.addEventListener('click', async event => {
        // Le lien reste utilisable sans JavaScript.
        if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        cancelSearch();
        form.reset();
        for (const name of ['q', 'province_id', 'category_id']) form.elements.namedItem(name).value = '';
        sortField.value = 'name_asc';
        clearPosition();
        if (await updateCities()) search();
    });

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        search();
    });
    form.addEventListener('input', (event) => {
        if (event.target.name !== 'q') return;
        cancelSearch();
        timer = setTimeout(() => search(), 350);
    });
    form.addEventListener('change', (event) => {
        if (event.target === province) {
            cancelSearch();
            status.textContent = 'Sélection de la province…';
        } else if (event.target.name !== 'q') search();
    });
    form.addEventListener('cities:ready', () => search());

    // Restaurer les champs et les villes AVANT de relancer la recherche.
    window.addEventListener('popstate', async () => {
        const currentNavigation = ++navigation;
        cancelSearch();
        const params = new URLSearchParams(location.search);
        if (latitudeField && longitudeField) {
            latitudeField.value = params.get('latitude') ?? '';
            longitudeField.value = params.get('longitude') ?? '';
        }
        for (const name of ['q', 'province_id', 'category_id', 'sort']) {
            const field = form.elements.namedItem(name);
            field.value =
                params.get(name) ?? (name === 'sort' ? 'name_asc' : '');
            if (name === 'sort' && field.value === '') field.value = 'name_asc';
        }
        const loaded = await updateCities(params.get('city_id') ?? '');
        if (currentNavigation !== navigation) return;
        if (loaded) search(false, false);
        else if (city.disabled)
            status.textContent =
                'Impossible de restaurer les villes. Réessaie ou recharge la page.';
    });
}
