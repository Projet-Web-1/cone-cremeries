/**
 * Affiche temporairement un message lié aux favoris.
 *
 * @param {string} messageText Texte à afficher.
 * @param {HTMLFormElement} favoriteForm Formulaire de favoris.
 * @param {boolean} isError Indique si le message est une erreur.
 * @returns {void}
 */
function showFavoriteMessage(messageText, favoriteForm, isError = false) {
    const existingMessage = document.querySelector("[data-favorite-message]");

    if (existingMessage !== null) {
        existingMessage.remove();
    }

    const messageElement = document.createElement("p");

    messageElement.textContent = messageText;
    messageElement.setAttribute("role", isError ? "alert" : "status");
    messageElement.setAttribute("aria-atomic", "true");
    messageElement.dataset.favoriteMessage = "";

    favoriteForm.after(messageElement);

    window.setTimeout(() => {
        messageElement.remove();
    }, 4000);
}
/**
 * Point d’entrée.
 *
 * @returns {void}
 */
function main() {
    const favoriteForm = document.querySelector('form[action*="/favorites"]');
    if (!(favoriteForm instanceof HTMLFormElement)) {
        return;
    }

    const favoriteSubmitButton = favoriteForm.querySelector(
        'button[type="submit"]',
    );
    if (!(favoriteSubmitButton instanceof HTMLButtonElement)) {
        return;
    }

    favoriteForm.addEventListener("submit", async (event) => {
        event.preventDefault();

        const favoriteAction = favoriteForm.getAttribute("action");
        if (favoriteAction === null) {
            return;
        }

        const favoriteUrl = new URL(favoriteAction, window.location.origin);
        const isRemovalRequest = favoriteUrl.pathname.endsWith("/delete");

        favoriteSubmitButton.disabled = true;
        favoriteForm.setAttribute("aria-busy", "true");

        try {
            const response = await fetch(favoriteUrl, {
                method: favoriteForm.method,
            });
            const returnedUrl = new URL(response.url);

            if (response.redirected && returnedUrl.pathname === "/login") {
                showFavoriteMessage(
                    "Votre session a expiré. Veuillez vous reconnecter.",
                    favoriteForm,
                    true,
                );
                return;
            }
            if (!response.ok) {
                throw new Error(
                    `Échec de la requête HTTP : ${response.status}`,
                );
            }

            if (isRemovalRequest) {
                favoriteUrl.pathname = favoriteUrl.pathname.slice(
                    0,
                    -"/delete".length,
                );

                favoriteForm.action = favoriteUrl.href;
                favoriteSubmitButton.textContent = "Ajouter aux favoris";

                showFavoriteMessage(
                    "Crèmerie retirée des favoris !",
                    favoriteForm,
                );
            } else {
                favoriteUrl.pathname = `${favoriteUrl.pathname}/delete`;
                favoriteForm.action = favoriteUrl.href;
                favoriteSubmitButton.textContent = "Retirer des favoris";

                showFavoriteMessage(
                    "Crèmerie ajoutée aux favoris !",
                    favoriteForm,
                );
            }
        } catch (error) {
            console.error("Erreur de favoris :", error);
            showFavoriteMessage(
                "Impossible de modifier les favoris. Veuillez réessayer.",
                favoriteForm,
                true,
            );
        } finally {
            favoriteSubmitButton.disabled = false;
            favoriteForm.setAttribute("aria-busy", "false");
        }
    });
}

main();
