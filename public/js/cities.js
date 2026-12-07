// PW1-30 : le changement de province charge les villes depuis notre API.
const form = document.querySelector('.shop-filters__form');
const province = document.querySelector('#shop-province');
const city = document.querySelector('#shop-city');
const status = document.querySelector('#city-status');
const retry = document.querySelector('#city-retry');
const allOptions = document.querySelector('#all-city-options');
let request = null;

export async function updateCities(keep = '') {
    request?.abort();
    const current = new AbortController();
    request = current;
    city.replaceChildren(new Option('Toutes les villes', ''));
    retry.hidden = true;
    status.hidden = true;
    city.disabled = true;

    try {
        if (!province.value) {
            city.append(allOptions.content.cloneNode(true));
        } else {
            status.textContent = 'Chargement des villes…';
            status.hidden = false;
            const response = await fetch(form.dataset.citiesUrl, {
                method: 'POST',
                body: new URLSearchParams({ province_id: province.value }),
                signal: current.signal,
            });
            if (!response.ok) throw new Error(`HTTP ${response.status}`);
            const cities = await response.json();
            if (request !== current) return false;
            if (
                !Array.isArray(cities) ||
                !cities.every(
                    (item) =>
                        item &&
                        /^\d+$/.test(String(item.id)) &&
                        typeof item.name === 'string',
                )
            ) {
                throw new Error('Réponse des villes invalide');
            }
            for (const item of cities) {
                city.add(new Option(item.name, String(item.id)));
            }
        }
        if (request !== current) return false;
        city.value = keep;
        if (city.selectedIndex < 0) city.value = '';
        status.hidden = true;
        city.disabled = false;
        return true;
    } catch (error) {
        if (request !== current || error.name === 'AbortError') return false;
        status.textContent = 'Impossible de charger les villes.';
        status.hidden = false;
        retry.hidden = false;
        console.error(error);
        return false;
    }
}

if (form && province && city && status && retry && allOptions) {
    async function onProvinceChange() {
        if (await updateCities()) {
            form.dispatchEvent(new Event('cities:ready'));
        }
    }
    province.addEventListener('change', onProvinceChange);
    retry.addEventListener('click', onProvinceChange);
}
