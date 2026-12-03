// Gère l'affichage de l'historique de recherche et la sauvegarde des recherches dans le localStorage

/**
 * Lit l'historique de recherche depuis le localStorage.
 * @param {string} cleStockage - Clé utilisée pour stocker l'historique dans le localStorage.
 * @returns {string[]} Tableau des termes recherchés.
 */
function lireHistoriqueRecherche(cleStockage) {
    const texte = localStorage.getItem(cleStockage);

    if (!texte) {
        return [];
    }

    try {
        const donnees = JSON.parse(texte);
        return Array.isArray(donnees) ? donnees : [];
    } catch {
        return [];
    }
}

/**
 * Écrit l'historique de recherche dans le localStorage.
 * @param {string[]} historique - Tableau des termes de recherche à sauvegarder.
 * @param {string} cleStockage - Clé utilisée pour stocker l'historique dans le localStorage.
 */
function ecrireHistoriqueRecherche(historique, cleStockage) {
    localStorage.setItem(cleStockage, JSON.stringify(historique));
}

/**
 * Ajoute une recherche à l'historique en tête de liste.
 * @param {string} terme - Terme de recherche saisi par l'utilisateur·rice.
 * @param {string} cleStockage - Clé utilisée pour stocker l'historique dans le localStorage.
 * @param {number} nombreMaxRecherches - Nombre maximal de termes conservés dans l'historique.
 */
function ajouterHistorique(terme, cleStockage, nombreMaxRecherches) {
    const termeNettoye = terme.trim();
    if (termeNettoye === '') {
        return;
    }

    const historique = lireHistoriqueRecherche(cleStockage);
    const historiqueFiltre = historique.filter(function (item) {
        return item.toLowerCase() !== termeNettoye.toLowerCase();
    });
    historiqueFiltre.unshift(termeNettoye);

    const historiqueLimite = historiqueFiltre.slice(0, nombreMaxRecherches);
    ecrireHistoriqueRecherche(historiqueLimite, cleStockage);
}

/**
 * Retire une recherche de l'historique et rafraîchit l'affichage.
 * @param {string} terme - Terme de recherche à supprimer.
 * @param {HTMLInputElement} searchInput - Champ de recherche.
 * @param {HTMLUListElement} historyList - Liste déroulante de l'historique.
 * @param {string} cleStockage - Clé utilisée pour stocker l'historique dans le localStorage.
 */
function supprimerHistorique(terme, searchInput, historyList, cleStockage) {
    const historique = lireHistoriqueRecherche(cleStockage);
    const historiqueFiltre = historique.filter(function (item) {
        return item.toLowerCase() !== terme.toLowerCase();
    });
    ecrireHistoriqueRecherche(historiqueFiltre, cleStockage);
    afficherHistoriqueRecherche(searchInput, historyList, cleStockage);
    searchInput.focus();
}

/**
 * Crée un élément <li> représentant un terme de l'historique, avec son texte et son bouton de suppression.
 * @param {string} terme - Terme de recherche à afficher.
 * @returns {HTMLLIElement} L'élément <li> prêt à être inséré dans la liste.
 */
function creerElementHistorique(terme) {
    const li = document.createElement('li');
    li.classList.add('search-history__item');
    li.setAttribute('role', 'option');

    const texte = document.createElement('span');
    texte.classList.add('search-history__text');
    texte.textContent = terme;

    const boutonSupprimer = document.createElement('button');
    boutonSupprimer.type = 'button';
    boutonSupprimer.classList.add('search-history__delete-btn');
    boutonSupprimer.setAttribute(
        'aria-label',
        `Supprimer « ${terme} » de l'historique de recherche`,
    );
    boutonSupprimer.textContent = '×';

    li.appendChild(texte);
    li.appendChild(boutonSupprimer);
    return li;
}

/**
 * Affiche l'historique de recherche dans la liste déroulante.
 * @param {HTMLInputElement} searchInput - Champ de recherche.
 * @param {HTMLUListElement} historyList - Liste déroulante de l'historique.
 * @param {string} cleStockage - Clé utilisée pour stocker l'historique dans le localStorage.
 */
function afficherHistoriqueRecherche(searchInput, historyList, cleStockage) {
    const historique = lireHistoriqueRecherche(cleStockage);
    historyList.replaceChildren();

    if (historique.length === 0) {
        cacherHistorique(searchInput, historyList);
        return;
    }

    historique.forEach(function (terme) {
        const li = creerElementHistorique(terme);
        historyList.appendChild(li);
    });

    historyList.hidden = false;
    searchInput.setAttribute('aria-expanded', 'true');
}

/**
 * Cache la liste déroulante de l'historique.
 * @param {HTMLInputElement} searchInput - Champ de recherche.
 * @param {HTMLUListElement} historyList - Liste déroulante de l'historique.
 */
function cacherHistorique(searchInput, historyList) {
    historyList.hidden = true;
    searchInput.setAttribute('aria-expanded', 'false');
}

/**
 * Gère les clics dans la liste d'historique : suppression ou sélection d'un terme.
 * @param {MouseEvent} event - Événement de clic déclenché dans la liste.
 * @param {HTMLInputElement} searchInput - Champ de recherche.
 * @param {HTMLUListElement} historyList - Liste déroulante de l'historique.
 * @param {string} cleStockage - Clé utilisée pour stocker l'historique dans le localStorage.
 */
function gererClicHistorique(event, searchInput, historyList, cleStockage) {
    const boutonSupprimer = event.target.closest('.search-history__delete-btn');
    if (boutonSupprimer) {
        event.stopPropagation();
        const li = boutonSupprimer.closest('.search-history__item');
        const terme = li.querySelector('.search-history__text').textContent;
        supprimerHistorique(terme, searchInput, historyList, cleStockage);
        return;
    }

    const item = event.target.closest('.search-history__item');
    if (!item) {
        return;
    }
    searchInput.value = item.querySelector('.search-history__text').textContent;
    cacherHistorique(searchInput, historyList);
}

/**
 * Cache la liste d'historique si l'utilisateur clique en dehors du champ de recherche ou de la liste.
 * @param {MouseEvent} event - Événement de clic déclenché sur le document.
 * @param {HTMLInputElement} searchInput - Champ de recherche.
 * @param {HTMLUListElement} historyList - Liste déroulante de l'historique.
 */
function gererClicExterieur(event, searchInput, historyList) {
    if (
        !searchInput.contains(event.target) &&
        !historyList.contains(event.target)
    ) {
        cacherHistorique(searchInput, historyList);
    }
}

/**
 * Enregistre la recherche dans le localStorage lors de la soumission du formulaire.
 * @param {HTMLInputElement} searchInput - Champ de recherche.
 * @param {string} cleStockage - Clé utilisée pour stocker l'historique dans le localStorage.
 * @param {number} nombreMaxRecherches - Nombre maximal de termes conservés dans l'historique.
 */
function gererSoumissionRecherche(
    searchInput,
    cleStockage,
    nombreMaxRecherches,
) {
    ajouterHistorique(searchInput.value, cleStockage, nombreMaxRecherches);
}

/* =========================
   Proximity
   ========================= */

/*
 * Initialise la zone de message et mets les événements sur le select de tri.
 * @returns {void}
 */

function initialiserTriProximite() {
    const idSelectTri = 'sort';
    const valeurTriProximite = 'proximity';
    const valeurTriParDefaut = 'name';
    const classeAnnuaire = 'creamery-directory';

    const sortSelect = document.getElementById(idSelectTri);
    if (!sortSelect) {
        return;
    }

    const searchForm = sortSelect.form;
    if (!searchForm) {
        return;
    }

    ajouterOptionProximite(sortSelect, valeurTriProximite);

    const messageStatut = document.createElement('p');
    messageStatut.classList.add('creamery-search__status');
    messageStatut.setAttribute('role', 'status');
    sortSelect.insertAdjacentElement('afterend', messageStatut);

    if (sortSelect.value === valeurTriProximite) {
        sortSelect.dataset.triPrecedent = valeurTriParDefaut;
        restaurerCoordonnees(searchForm);
    } else {
        sortSelect.dataset.triPrecedent = sortSelect.value;
    }

    sortSelect.addEventListener('change', function () {
        gererChangementTri(
            sortSelect,
            searchForm,
            messageStatut,
            valeurTriProximite,
        );
    });

    window.addEventListener('popstate', function () {
        gererNavigationHistorique(
            sortSelect,
            searchForm,
            messageStatut,
            valeurTriProximite,
            classeAnnuaire,
        );
    });
}

/**
 * Ajoute l'option de tri par distance au select « Trier par » et la sélectionne si l'URL la demande.
 * @param {HTMLSelectElement} sortSelect - Select de tri.
 * @param {string} valeurTriProximite - Valeur de l'option de tri par proximité.
 * @returns {void}
 */
function ajouterOptionProximite(sortSelect, valeurTriProximite) {
    const option = document.createElement('option');
    option.value = valeurTriProximite;
    option.textContent = "Distance (plus proche d'abord)";
    sortSelect.appendChild(option);

    const parametres = new URLSearchParams(window.location.search);
    if (parametres.get('sort') === valeurTriProximite) {
        sortSelect.value = valeurTriProximite;
    }
}

/**
 * Demande la position de l'utilisateur au navigateur.
 * @returns {Promise<GeolocationPosition>} Promesse réussi avec la position ou rejetée en cas d'erreur.
 */
function obtenirPositionUtilisateur() {
    return new Promise(function (resolve, reject) {
        if (!navigator.geolocation) {
            reject(
                new Error(
                    "La géolocalisation n'est pas supportée par ce navigateur.",
                ),
            );
            return;
        }

        navigator.geolocation.getCurrentPosition(resolve, reject, {
            timeout: 10000,
        });
    });
}

/**
 * Retourne le message à afficher selon l'erreur de géolocalisation.
 * @param {GeolocationPositionError|Error} erreur - Erreur survenue pendant la demande de position.
 * @returns {string} Message destiné à l'utilisateur.
 */
function obtenirMessageErreurPosition(erreur) {
    if (!(erreur instanceof GeolocationPositionError)) {
        return erreur.message;
    }

    if (erreur.code === erreur.PERMISSION_DENIED) {
        return 'Accès à ta position refusé. Autorise la localisation pour trier par distance.';
    }

    return "Impossible d'obtenir ta position pour le moment.";
}

/**
 * Ajoute un champ caché au formulaire et met à jour sa valeur.
 * @param {HTMLFormElement} searchForm - Formulaire de recherche.
 * @param {string} nom - Nom du champ.
 * @param {string} valeur - Valeur du champ.
 * @returns {void}
 */
function definirChampCache(searchForm, nom, valeur) {
    const champ = document.createElement('input');
    champ.type = 'hidden';
    champ.name = nom;
    champ.value = valeur;
    searchForm.appendChild(champ);
}

/**
 * Retire les champs cachés du formulaire.
 * @param {HTMLFormElement} searchForm - Formulaire de recherche.
 * @returns {void}
 */
function retirerChampsCoordonnees(searchForm) {
    const champLatitude = searchForm.elements.namedItem('latitude');
    const champLongitude = searchForm.elements.namedItem('longitude');

    if (champLatitude) {
        champLatitude.remove();
    }

    if (champLongitude) {
        champLongitude.remove();
    }
}

/**
 * Remet les coordonnées de l'URL dans le formulaire, pour que le bouton les renvoies au serveur.
 * @param {HTMLFormElement} searchForm - Formulaire de recherche.
 * @returns {void}
 */
function restaurerCoordonnees(searchForm) {
    const parametres = new URLSearchParams(window.location.search);
    const latitude = parametres.get('latitude');
    const longitude = parametres.get('longitude');

    if (latitude === null || longitude === null) {
        return;
    }

    definirChampCache(searchForm, 'latitude', latitude);
    definirChampCache(searchForm, 'longitude', longitude);
}

/**
 * Construit l'URL de recherche à partir des valeurs du formulaire.
 * @param {HTMLFormElement} searchForm - Formulaire de recherche.
 * @returns {string} URL complète avec les paramètres de recherche.
 */
function construireUrlRecherche(searchForm) {
    const url = new URL(searchForm.action, window.location.origin);
    const parametres = new URLSearchParams(new FormData(searchForm));

    url.search = parametres.toString();
    return url.toString();
}

/**
 * Affiche un message dans la zone de statut.
 * @param {HTMLParagraphElement} messageStatut - Zone de message.
 * @param {string} texte - Texte à afficher (vide pour effacer).
 * @returns {void}
 */
function afficherMessageStatut(messageStatut, texte) {
    messageStatut.textContent = texte;
}

/**
 * Va chercher les résultats à l'URL donnée.
 * @param {string} url - URL des résultats.
 * @param {string} classeAnnuaire - Classe CSS de l'annuaire des crèmeries.
 * @throws {ErreurReponseServeur}
 * @returns {Promise<string>} Corps de la réponse reçue.
 */
async function chargerResultats(url, classeAnnuaire) {
    const annuaire = document.getElementsByClassName(classeAnnuaire)[0];
    if (annuaire) {
        annuaire.setAttribute('aria-busy', 'true');
    }

    try {
        const reponse = await fetch(url);

        if (!reponse.ok) {
            throw new ErreurReponseServeur(
                `Le serveur a répondu avec une erreur : ${reponse.status}`,
            );
        }

        const texteHtml = await reponse.text();
        return texteHtml;
    } finally {
        if (annuaire) {
            annuaire.setAttribute('aria-busy', 'false');
        }
    }
}

/**
 * Réagit au changement du select « Trier par ». Si « proximity » est choisi, demande la position et l'ajoute au formulaire.
 * @param {HTMLSelectElement} sortSelect - Select de tri.
 * @param {HTMLFormElement} searchForm - Formulaire de recherche.
 * @param {HTMLParagraphElement} messageStatut - Zone de message.
 * @param {string} valeurTriProximite - Valeur de l'option de tri par proximité.
 * @returns {Promise<void>}
 */
async function gererChangementTri(
    sortSelect,
    searchForm,
    messageStatut,
    valeurTriProximite,
) {
    if (sortSelect.value !== valeurTriProximite) {
        sortSelect.dataset.triPrecedent = sortSelect.value;
        retirerChampsCoordonnees(searchForm);
        afficherMessageStatut(messageStatut, '');
        return;
    }

    const boutonAppliquer = Array.from(searchForm.elements).find(
        function (element) {
            return element.type === 'submit';
        },
    );
    boutonAppliquer.disabled = true;

    afficherMessageStatut(messageStatut, 'Recherche de ta position…');

    let position;
    try {
        position = await obtenirPositionUtilisateur();
    } catch (erreur) {
        boutonAppliquer.disabled = false;

        if (sortSelect.value !== valeurTriProximite) {
            return;
        }

        console.error(erreur);
        sortSelect.value = sortSelect.dataset.triPrecedent;
        afficherMessageStatut(
            messageStatut,
            obtenirMessageErreurPosition(erreur),
        );
        return;
    }

    boutonAppliquer.disabled = false;

    if (sortSelect.value !== valeurTriProximite) {
        return;
    }

    retirerChampsCoordonnees(searchForm);
    definirChampCache(searchForm, 'latitude', String(position.coords.latitude));
    definirChampCache(
        searchForm,
        'longitude',
        String(position.coords.longitude),
    );

    afficherMessageStatut(
        messageStatut,
        'Position trouvée. Appuie sur « Appliquer » pour trier par distance.',
    );
}

/* =========================
   Recherche, filtres et tri
   ========================= */

class ErreurReponseServeur extends Error {}
class ErreurDonneesInvalides extends Error {}

/**
 * @typedef {Object} Adresse
 * @property {string} street
 * @property {string} city
 * @property {string} province
 */

/**
 * @typedef {Object} Image
 * @property {string} url
 * @property {string} caption
 */

/**
 * @typedef {Object} Cremerie
 * @property {number} id
 * @property {string} name
 * @property {string} description
 * @property {Adresse} address
 * @property {number} average_rating
 * @property {string[]} categories
 * @property {Image | null} image
 */

/**
 * Vérifie que la valeur correspond à une adresse.
 * @param {unknown} valeur - Valeur à vérifier.
 * @returns {boolean}
 */
function estAdresse(valeur) {
    return (
        typeof valeur === 'object' &&
        valeur !== null &&
        'street' in valeur &&
        typeof valeur.street === 'string' &&
        'city' in valeur &&
        typeof valeur.city === 'string' &&
        'province' in valeur &&
        typeof valeur.province === 'string'
    );
}

/**
 * Vérifie que la valeur correspond à une image.
 * @param {unknown} valeur - Valeur à vérifier.
 * @returns {boolean}
 */
function estImage(valeur) {
    return (
        typeof valeur === 'object' &&
        valeur !== null &&
        'url' in valeur &&
        typeof valeur.url === 'string' &&
        'caption' in valeur &&
        typeof valeur.caption === 'string'
    );
}

/**
 * Vérifie que la valeur correspond à une crèmerie.
 * @param {unknown} valeur - Valeur à vérifier.
 * @returns {boolean}
 */
function estCremerie(valeur) {
    return (
        typeof valeur === 'object' &&
        valeur !== null &&
        'id' in valeur &&
        typeof valeur.id === 'number' &&
        'name' in valeur &&
        typeof valeur.name === 'string' &&
        'description' in valeur &&
        typeof valeur.description === 'string' &&
        'address' in valeur &&
        estAdresse(valeur.address) &&
        'average_rating' in valeur &&
        typeof valeur.average_rating === 'number' &&
        'categories' in valeur &&
        Array.isArray(valeur.categories) &&
        (!('image' in valeur) ||
            valeur.image === null ||
            estImage(valeur.image))
    );
}

/**
 * Récupère les crèmeries en JSON et vérifie les données reçues.
 * @param {URL} urlApi
 * @param {string} classeAnnuaire
 * @throws {ErreurReponseServeur}
 * @throws {ErreurDonneesInvalides}
 * @returns {Promise<Cremerie[]>}
 */
async function chargerCremeries(urlApi, classeAnnuaire) {
    const texteJson = await chargerResultats(urlApi.href, classeAnnuaire);
    const donnees = JSON.parse(texteJson);

    if (
        typeof donnees !== 'object' ||
        donnees === null ||
        !('shops' in donnees) ||
        !Array.isArray(donnees.shops) ||
        !donnees.shops.every(estCremerie)
    ) {
        throw new ErreurDonneesInvalides('Données de crèmeries invalides.');
    }

    return donnees.shops;
}

/*
 * Branche la recherche et les filtres du formulaire pour mettre à jour les résultats sans recharger la page.
 * @returns {void}
 */
function initialiserRechercheFiltres() {
    const idSelectTri = 'sort';
    const classeAnnuaire = 'creamery-directory';
    const classeStatut = 'creamery-search__status';

    const sortSelect = document.getElementById(idSelectTri);
    if (!sortSelect) {
        return;
    }

    const searchForm = sortSelect.form;
    if (!searchForm) {
        return;
    }

    const messageStatut = document.getElementsByClassName(classeStatut)[0];
    if (!messageStatut) {
        return;
    }

    searchForm.addEventListener('submit', function (event) {
        event.preventDefault();
        rechercherCremeries(
            searchForm,
            messageStatut,
            classeAnnuaire,
            '',
            true,
        );
    });
}

/**
 * Construit l'URL de l'API à partir des valeurs du formulaire.
 * @param {HTMLFormElement} searchForm - Formulaire de recherche.
 * @returns {URL} URL de l'API avec les paramètres de recherche.
 */
function construireUrlApi(searchForm) {
    const url = new URL('/api/stores', window.location.origin);
    const donnees = new FormData(searchForm);

    donnees.forEach(function (valeur, nom) {
        if (valeur !== '') {
            url.searchParams.append(nom, valeur);
        }
    });

    return url;
}

/**
 * Crée un élément avec une classe et un texte.
 * @param {string} balise - Nom de la balise.
 * @param {string} classe - Classe CSS.
 * @param {string} texte - Texte de l'élément.
 * @returns {HTMLElement} Élément créé.
 */
function creerElement(balise, classe, texte) {
    const element = document.createElement(balise);

    if (classe !== '') {
        element.classList.add(classe);
    }

    if (texte !== '') {
        element.textContent = texte;
    }

    return element;
}

/**
 * Crée l'adresse de la crèmerie.
 * @param {{street: string, city: string, province: string}} adresse - Adresse de la crèmerie.
 * @returns {HTMLElement} Élément <address>.
 */
function creerAdresse(adresse) {
    const element = document.createElement('address');

    element.appendChild(document.createTextNode(adresse.street));
    element.appendChild(document.createElement('br'));
    element.appendChild(
        document.createTextNode(`${adresse.city}, ${adresse.province}`),
    );

    return element;
}

/**
 * Crée la carte d'une crèmerie, avec le même balisage que shop_list.gotmpl.
 * @param {Cremerie} cremerie - Crèmerie à afficher.
 * @returns {HTMLElement} Élément <article> de la carte.
 */
function creerCarte(cremerie) {
    const lienFiche = `/shops/${cremerie.id}`;
    const carte = creerElement('article', 'shop-card', '');

    if (cremerie.image) {
        const figure = creerElement('figure', 'shop-card__figure', '');
        const lienImage = document.createElement('a');
        lienImage.href = lienFiche;

        const image = creerElement('img', 'shop-card__image', '');
        image.src = cremerie.image.url;
        image.alt = cremerie.image.caption;
        image.loading = 'lazy';

        lienImage.appendChild(image);
        figure.appendChild(lienImage);
        figure.appendChild(
            creerElement(
                'figcaption',
                'shop-card__caption',
                cremerie.image.caption,
            ),
        );
        carte.appendChild(figure);
    }

    const titre = creerElement('h2', 'shop-card__title', '');
    const lienTitre = creerElement('a', 'shop-card__link', cremerie.name);
    lienTitre.href = lienFiche;
    titre.appendChild(lienTitre);
    carte.appendChild(titre);

    carte.appendChild(creerAdresse(cremerie.address));

    if (cremerie.average_rating) {
        carte.appendChild(
            creerElement(
                'p',
                'shop-card__rating',
                `Note moyenne : ${cremerie.average_rating.toFixed(1)}/5`,
            ),
        );
    }

    if (cremerie.description) {
        carte.appendChild(
            creerElement('p', 'shop-card__description', cremerie.description),
        );
    }

    if (cremerie.categories.length > 0) {
        const categories = creerElement('ul', 'shop-card__categories', '');

        cremerie.categories.forEach(function (nomCategorie) {
            categories.appendChild(
                creerElement('li', 'shop-card__category', nomCategorie),
            );
        });

        carte.appendChild(categories);
    }

    return carte;
}

/**
 * Remplace les résultats de l'annuaire par les crèmeries reçues, sans remplacer le formulaire.
 * @param {Cremerie[]} cremeries - Crèmeries à afficher.
 * @param {HTMLFormElement} searchForm - Formulaire de recherche.
 * @param {string} classeAnnuaire - Classe CSS de l'annuaire des crèmeries.
 * @returns {void}
 */
function afficherCremeries(cremeries, searchForm, classeAnnuaire) {
    const annuaire = document.getElementsByClassName(classeAnnuaire)[0];

    if (!annuaire) {
        throw new Error("L'annuaire des crèmeries est introuvable.");
    }

    Array.from(annuaire.children).forEach(function (enfant) {
        if (enfant !== searchForm) {
            enfant.remove();
        }
    });

    if (cremeries.length === 0) {
        annuaire.appendChild(
            creerElement('p', 'shop-list__empty', 'Aucune crèmerie trouvée.'),
        );
        return;
    }

    const liste = creerElement('ol', 'shop-list', '');

    cremeries.forEach(function (cremerie) {
        const element = creerElement('li', 'shop-list__item', '');
        element.appendChild(creerCarte(cremerie));
        liste.appendChild(element);
    });

    annuaire.appendChild(
        creerElement(
            'p',
            'shop-list__count',
            `${cremeries.length} crèmerie(s)`,
        ),
    );
    annuaire.appendChild(liste);
}

/**
 * Charge les crèmeries en JSON selon le formulaire, affiche les résultats et met à jour l'URL de la page.
 * @param {HTMLFormElement} searchForm - Formulaire de recherche.
 * @param {HTMLParagraphElement} messageStatut - Zone de message.
 * @param {string} classeAnnuaire - Classe CSS de l'annuaire des crèmeries.
 * @param {string} messageSucces - Message affiché après le chargement (vide pour effacer le message).
 * @param {boolean} ajouterEntreeHistorique - Ajoute une entrée dans l'historique du navigateur (faux lors d'un popstate).
 * @throws {Error} Relance les erreurs inattendues.
 * @returns {Promise<void>}
 */
async function rechercherCremeries(
    searchForm,
    messageStatut,
    classeAnnuaire,
    messageSucces,
    ajouterEntreeHistorique,
) {
    // Numéro de la requête, pour ignorer une réponse arrivée après une requête plus récente
    const numeroRequete = String(
        Number(searchForm.dataset.numeroRequete || '0') + 1,
    );
    searchForm.dataset.numeroRequete = numeroRequete;

    const urlApi = construireUrlApi(searchForm);
    const urlPage = construireUrlRecherche(searchForm);

    try {
        const cremeries = await chargerCremeries(urlApi, classeAnnuaire);

        if (searchForm.dataset.numeroRequete !== numeroRequete) {
            return;
        }

        afficherCremeries(cremeries, searchForm, classeAnnuaire);

        if (ajouterEntreeHistorique && urlPage !== window.location.href) {
            history.pushState(null, '', urlPage);
        }

        afficherMessageStatut(messageStatut, messageSucces);
    } catch (erreur) {
        if (searchForm.dataset.numeroRequete !== numeroRequete) {
            return;
        }

        console.error(erreur);

        switch (true) {
            case erreur instanceof ErreurReponseServeur:
                afficherMessageStatut(
                    messageStatut,
                    "Le serveur n'a pas pu faire la recherche. Vérifie les filtres choisis.",
                );
                break;
            case erreur instanceof ErreurDonneesInvalides:
            case erreur instanceof SyntaxError:
                afficherMessageStatut(
                    messageStatut,
                    'Les données reçues du serveur sont invalides.',
                );
                break;
            case erreur instanceof TypeError:
                afficherMessageStatut(
                    messageStatut,
                    'Impossible de joindre le serveur. Vérifie ta connexion.',
                );
                break;
            default:
                afficherMessageStatut(
                    messageStatut,
                    'Une erreur est survenue pendant le chargement des résultats.',
                );
                throw erreur;
        }
    }
}

/* =========================
   Précédent et Suivant
   ========================= */

/**
 * Remet les valeurs de l'URL dans les champs du formulaire.
 * @param {HTMLFormElement} searchForm - Formulaire de recherche.
 * @returns {void}
 */
function remplirFormulaire(searchForm) {
    const parametres = new URLSearchParams(window.location.search);

    Array.from(searchForm.elements).forEach(function (champ) {
        if (champ instanceof HTMLSelectElement) {
            const valeur = parametres.get(champ.name);

            if (valeur !== null) {
                champ.value = valeur;
            }

            // Si sa valeur n'existe pas dans le select
            if (valeur === null || champ.selectedIndex === -1) {
                champ.selectedIndex = 0;
            }
            return;
        }

        if (!(champ instanceof HTMLInputElement)) {
            return;
        }

        if (champ.type === 'checkbox') {
            champ.checked = parametres.getAll(champ.name).includes(champ.value);
            return;
        }

        if (champ.type === 'search') {
            const valeur = parametres.get(champ.name);
            champ.value = valeur === null ? '' : valeur;
        }
    });
}

/**
 * Remet le formulaire dans l'URL, puis recharge les résultats sans recharger la page.
 * @param {HTMLSelectElement} sortSelect - Select de tri.
 * @param {HTMLFormElement} searchForm - Formulaire de recherche.
 * @param {HTMLParagraphElement} messageStatut - Zone de message.
 * @param {string} valeurTriProximite - Valeur de l'option de tri par proximité.
 * @param {string} classeAnnuaire - Classe CSS de l'annuaire des crèmeries.
 * @returns {void}
 */
function gererNavigationHistorique(
    sortSelect,
    searchForm,
    messageStatut,
    valeurTriProximite,
    classeAnnuaire,
) {
    remplirFormulaire(searchForm);

    retirerChampsCoordonnees(searchForm);
    restaurerCoordonnees(searchForm);

    if (sortSelect.value !== valeurTriProximite) {
        sortSelect.dataset.triPrecedent = sortSelect.value;
    }

    // L'URL est déjà la bonne : on n'ajoute pas d'entrée dans l'historique
    rechercherCremeries(searchForm, messageStatut, classeAnnuaire, '', false);
}

/* =========================
   Élément search-history
   ========================= */

/**
 * Search-history: enveloppe un champ de recherche et lui ajoute l'historique des recherches.
 * L'historique est gardé dans le localStorage et peut être utilisé sur toutes les pages.
 */
class SearchHistory extends HTMLElement {
    constructor() {
        super();
    }

    /*
     * Initialisation de la structure DOM de l'historique de recherche et branche les événements sur le champ de recherche.
     */
    connectedCallback() {
        const cleStockage = 'historiquerecherches';
        const nombreMaxRecherches = 10;

        const searchInput = this.querySelector('input');
        if (!searchInput) {
            return;
        }

        const conteneur = document.createElement('div');
        conteneur.classList.add('search-container');
        searchInput.insertAdjacentElement('beforebegin', conteneur);

        const historyList = document.createElement('ul');
        historyList.classList.add('search-history');
        historyList.id = 'search-history-list';
        historyList.setAttribute('role', 'listbox');
        historyList.setAttribute('aria-label', 'Historique de recherche');
        historyList.hidden = true;

        conteneur.appendChild(historyList);
        conteneur.appendChild(searchInput);

        searchInput.setAttribute('role', 'combobox');
        searchInput.setAttribute('aria-autocomplete', 'list');
        searchInput.setAttribute('aria-haspopup', 'listbox');
        searchInput.setAttribute('aria-controls', historyList.id);
        searchInput.setAttribute('aria-expanded', 'false');

        searchInput.addEventListener('focus', function () {
            afficherHistoriqueRecherche(searchInput, historyList, cleStockage);
        });

        searchInput.addEventListener('click', function () {
            afficherHistoriqueRecherche(searchInput, historyList, cleStockage);
        });

        historyList.addEventListener('click', function (event) {
            gererClicHistorique(event, searchInput, historyList, cleStockage);
        });

        document.addEventListener('click', function (event) {
            gererClicExterieur(event, searchInput, historyList);
        });

        const searchForm = searchInput.form;
        if (searchForm) {
            searchForm.addEventListener('submit', function () {
                gererSoumissionRecherche(
                    searchInput,
                    cleStockage,
                    nombreMaxRecherches,
                );
            });
        }
    }
}

customElements.define('search-history', SearchHistory);

/* =========================
   Élément live-search
   ========================= */

/**
 * Live-search: enveloppe le formulaire de recherche et les résultats.
 * La recherche, les filtres et le tri se font sans rechargement de page.
 */
class LiveSearch extends HTMLElement {
    constructor() {
        super();
    }

    connectedCallback() {
        const searchForm = this.querySelector('form');
        if (!searchForm) {
            return;
        }

        initialiserTriProximite();
        initialiserRechercheFiltres();
    }
}

customElements.define('live-search', LiveSearch);
