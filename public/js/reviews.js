main();

/**
 * Initialise l'affichage du formulaire d'avis et la gestion de sa soumission.
 * @returns {void}
 */
function main() {
    setupReviewLink();
    setupReviewSubmit();
}

/**
 * Intercepte le clic sur « Écrire un avis » et affiche le formulaire
 * sur la page de détails s'il n'est pas déjà présent.
 * @returns {void}
 */
function setupReviewLink() {
    let isLoading = false;

    const reviewLink = document.querySelector(".reviews__link");

    if (!reviewLink) {
        return;
    }

    reviewLink.addEventListener("click", async (event) => {
        event.preventDefault();

        if (isLoading) {
            return;
        }

        const existingForm = document.querySelector(".review-create");

        if (existingForm) {
            return;
        }

        const statusMessage = document.querySelector(".reviews__status");

        if (statusMessage) {
            statusMessage.textContent = "";
        }
        isLoading = true;

        try {
            const reviewPage = await fetchReviewForm(reviewLink.href);
            const reviewForm = reviewPage.querySelector(".review-create");

            if (!reviewForm) {
                throw new Error(
                    "Le formulaire d'avis est introuvable dans la page reçue.",
                );
            }

            reviewLink.after(reviewForm);
            reviewLink.hidden = true;

            const cancelLink = reviewForm.querySelector(
                ".review-create__cancel",
            );

            if (cancelLink) {
                cancelLink.addEventListener("click", (event) => {
                    event.preventDefault();
                    reviewForm.remove();
                    reviewLink.hidden = false;
                });
            }
        } catch (error) {
            errorManagement("form");
        } finally {
            isLoading = false;
        }
    });
}

/**
 * Récupère la page de création d'un avis et la convertit en document HTML.
 * @param {string} url URL de la page de création d'un avis.
 * @returns {Promise<Document>} Le document HTML reçu du serveur.
 */
async function fetchReviewForm(url) {
    const response = await fetch(url);

    if (!response.ok) {
        throw new Error(`Erreur HTTP ${response.status}`);
    }

    const html = await response.text();

    return parseHtmlDocument(html);
}

/**
 * Convertit une chaîne HTML en document pour pouvoir y chercher des éléments.
 * @param {string} html HTML renvoyé par le serveur.
 * @returns {Document} Le document HTML obtenu.
 */
function parseHtmlDocument(html) {
    const parser = new DOMParser();
    const reviewPage = parser.parseFromString(html, "text/html");

    return reviewPage;
}

/**
 * Intercepte la soumission du formulaire d'avis ajouté dans la page,
 * afin d'empêcher son envoi normal et le rechargement de la page.
 * @returns {void}
 */
function setupReviewSubmit() {
    const mainElement = document.querySelector("main");

    if (!mainElement) {
        return;
    }

    mainElement.addEventListener("submit", (event) => {
        if (!event.target.closest(".review-create")) {
            return;
        }

        event.preventDefault();
        submitReview(event.target);
    });
}

/**
 * Envoie l'avis au serveur et, si la publication réussit, remplace
 * la section des avis par sa version mise à jour.
 *
 * @param {HTMLFormElement} form Formulaire d'avis soumis.
 * @returns {Promise<void>} Se termine après le traitement de la réponse.
 */
async function submitReview(form) {
    // Empêche deux envois simultanés du même formulaire.
    if (form.dataset.submitting === "true") {
        return;
    }

    form.dataset.submitting = "true";

    const statusMessage = document.querySelector(".reviews .reviews__status");

    if (statusMessage) {
        statusMessage.textContent = "";
    }

    const data = new URLSearchParams(new FormData(form));

    try {
        let response;

        try {
            response = await fetch(form.action, {
                method: form.method,
                body: data,
            });
        } catch (error) {
            errorManagement("network");
            return;
        }

        if (!response.ok) {
            if (response.status === 422) {
                errorManagement("validation");
            } else {
                errorManagement("server");
            }

            return;
        }

        const returnedPath = new URL(response.url).pathname;
        const currentPath = window.location.pathname;

        if (response.redirected && returnedPath === currentPath) {
            const reviewPage = parseHtmlDocument(await response.text());
            const newReviewSection = reviewPage.querySelector(".reviews");
            const reviewSection = document.querySelector(".reviews");

            if (!newReviewSection || !reviewSection) {
                errorManagement("unexpected");
                return;
            }

            reviewSection.replaceWith(newReviewSection);
            setupReviewLink();
            errorManagement("success");
        } else if (returnedPath === "/login") {
            errorManagement("session");
        } else {
            errorManagement("unexpected");
        }
    } catch (error) {
        console.error(error);
        errorManagement("unexpected");
    } finally {
        form.dataset.submitting = "false";
    }
}

/**
 * Affiche un message lié aux avis dans la section des avis.
 * @param {string} errorType Type de message à afficher.
 * @returns {void}
 */
function errorManagement(errorType) {
    let message;

    switch (errorType) {
        case "network":
            message =
                "Impossible de publier l'avis. Vérifiez votre connexion et réessayez.";
            break;

        case "server":
            message =
                "Le serveur n'a pas pu publier l'avis. Réessayez dans un instant.";
            break;

        case "validation":
            message =
                "Certains renseignements sont invalides. Vérifiez la note et le texte de votre avis.";
            break;

        case "session":
            message =
                "Votre session a expiré. Reconnectez-vous avant de publier votre avis.";
            break;

        case "unexpected":
            message = "Une erreur est survenue. Veuillez réessayer.";
            break;

        case "form":
            message = "Impossible d'ouvrir le formulaire d'avis. Réessayez.";
            break;

        case "success":
            message = "Votre avis a été publié avec succès.";
            break;

        default:
            return;
    }

    const statusMessage = document.querySelector(".reviews__status");

    if (!statusMessage) {
        return;
    }

    statusMessage.textContent = message;
}
