main();
/**
 * Initialise le filtrage des villes dans les formulaires de crèmerie.
 * Conserve la ville sélectionnée au chargement de la page de modification.
 * @returns {void}
 */
function main() {
    const province = document.querySelector("#province");
    const city = document.querySelector("#city");

    if (
        !(province instanceof HTMLSelectElement) ||
        !(city instanceof HTMLSelectElement)
    ) {
        return;
    }

    const allCityOptions = Array.from(city.options);
    const initialCityId = city.value;

    province.addEventListener("change", () => {
        updateCities(province, city, allCityOptions);
    });

    updateCities(province, city, allCityOptions, initialCityId);
}

/**
 * Affiche les villes de la province sélectionnée.
 * Gère l'attente, les erreurs et la possibilité de réessayer.
 * Ignore les réponses des anciennes demandes.
 *
 * @param {HTMLSelectElement} province - Champ de sélection de la province.
 * @param {HTMLSelectElement} city - Champ de sélection de la ville.
 * @param {HTMLOptionElement[]} allCityOptions - Toutes les options de villes d'origine.
 * @param {string} [cityIdToKeep=""] - Ville à conserver sélectionnée au chargement.
 * @returns {Promise<void>} Se termine après le traitement de la demande.
 */
async function updateCities(province, city, allCityOptions, cityIdToKeep = "") {
    const previousRequestId = Number(city.dataset.requestId) || 0;
    const requestId = previousRequestId + 1;
    city.dataset.requestId = String(requestId);

    document.querySelector("#city-error")?.remove();
    document.querySelector("#city-retry")?.remove();

    city.replaceChildren(allCityOptions[0]);
    city.disabled = true;

    if (!province.value) return;

    const provinceId = province.value;
    const loadingOption = document.createElement("option");
    loadingOption.value = "";
    loadingOption.textContent = "Chargement des villes…";
    city.replaceChildren(loadingOption);

    try {
        const ids = await getCityIds(provinceId);
        if (Number(city.dataset.requestId) !== requestId) return;

        city.replaceChildren(allCityOptions[0]);

        for (const option of allCityOptions) {
            if (ids.includes(option.value)) {
                city.append(option);
            }
        }

        if (ids.includes(cityIdToKeep)) {
            city.value = cityIdToKeep;
        }

        city.disabled = false;
    } catch (error) {
        if (Number(city.dataset.requestId) !== requestId) return;

        city.replaceChildren(allCityOptions[0]);

        const errorMessage = document.createElement("p");
        errorMessage.id = "city-error";
        errorMessage.textContent = "Impossible de charger les villes.";
        errorMessage.setAttribute("role", "alert");

        const retryButton = document.createElement("button");
        retryButton.id = "city-retry";
        retryButton.type = "button";
        retryButton.textContent = "Réessayer";

        retryButton.addEventListener("click", () => {
            updateCities(province, city, allCityOptions, cityIdToKeep);
        });

        city.after(errorMessage, retryButton);

        console.error("Impossible de charger les villes :", error);
    }
}

/**
 * Demande au serveur les identifiants des villes d'une province.
 *
 * @param {string} provinceId - Identifiant de la province, par exemple "10".
 * @returns {Promise<string[]>} Identifiants des villes de cette province.
 */
async function getCityIds(provinceId) {
    const url = new URL("/api/cities", window.location.origin);
    const response = await fetch(url, {
        method: "POST",
        headers: {
            "Content-Type": "application/json",
        },
        body: JSON.stringify({ province_id: provinceId }),
    });

    if (!response.ok) {
        throw new Error(`Erreur HTTP ${response.status}`);
    }

    const data = await response.json();
    return data.city_ids.map((id) => String(id));
}
