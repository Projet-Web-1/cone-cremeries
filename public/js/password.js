main();

/**
 * Initialise les boutons d'affichage des mots de passe
 * et met à jour leurs icônes lors d'un changement de thème.
 *
 * @returns {void}
 */
function main() {
    const passwordInputs = getPasswordInputs();

    passwordInputs.forEach((passwordInput) => {
        const passwordField = setupPasswordField(passwordInput);

        if (passwordField !== null) {
            const passwordToggle = createPasswordToggle();

            const toggleButton = passwordToggle.toggleButton;
            const toggleIcon = passwordToggle.toggleIcon;

            toggleButton.append(toggleIcon);
            passwordField.append(toggleButton);

            toggleButton.addEventListener("click", () =>
                updatePasswordToggle(toggleButton, toggleIcon, passwordInput),
            );
        }
    });

    // Étape 3 : validation à l'inscription.
    setupPasswordValidation();

    document.addEventListener("themechange", () => {
        passwordInputs.forEach((passwordInput) => {
            const passwordField = passwordInput.closest(".password-field");
            const toggleIcon = passwordField?.querySelector(".passwordIcon");

            if (toggleIcon instanceof HTMLImageElement) {
                const iconName =
                    passwordInput.type === "text" ? "eye-off" : "eye-on";

                toggleIcon.src = getPasswordIconPath(iconName);
            }
        });
    });
}

/**
 * Initialise la validation du mot de passe à l'inscription.
 *
 * @returns {void}
 */
function setupPasswordValidation() {
    const passwordInput = document.querySelector(
        'form[action="/register"] input[name="password"], ' +
            'form[action="/user/password"] input[name="new_password"]',
    );

    if (!(passwordInput instanceof HTMLInputElement)) {
        return;
    }

    let requestNumber = 0;

    passwordInput.addEventListener("input", async () => {
        requestNumber++;

        const currentRequest = requestNumber;
        const password = passwordInput.value;

        updatePasswordRequirements(password);
        showPasswordFeedback(false);

        if (password === "") {
            return;
        }

        try {
            const isValid = await validatePassword(password);

            if (currentRequest !== requestNumber) {
                return;
            }

            showPasswordFeedback(isValid);
        } catch (error) {
            if (currentRequest !== requestNumber) {
                return;
            }

            console.error("Erreur de validation :", error);
            showPasswordValidationError();
        }
    });
}

/**
 * Met à jour l'affichage d'un critère de mot de passe.
 *
 * @param {HTMLElement} element Élément du critère.
 * @param {boolean} isValid Indique si le critère est respecté.
 * @returns {void}
 */
function updatePasswordRequirement(element, isValid) {
    element.classList.toggle("is-valid", isValid);
}

/**
 * Met à jour les critères pendant la saisie du mot de passe.
 *
 * @param {string} password Mot de passe saisi.
 * @returns {void}
 */
function updatePasswordRequirements(password) {
    const requirements = document.querySelector("#password-help");

    if (!(requirements instanceof HTMLElement)) {
        return;
    }

    const lengthElement = requirements.querySelector("[data-password-length]");
    const uppercaseElement = requirements.querySelector(
        "[data-password-uppercase]",
    );
    const digitElement = requirements.querySelector("[data-password-digit]");

    if (!lengthElement || !uppercaseElement || !digitElement) {
        return;
    }

    requirements.hidden = password.length === 0;

    const minimumLength = 8;
    const remaining = Math.max(0, minimumLength - password.length);

    if (remaining === 0) {
        lengthElement.textContent = "8 caractères minimum";
    } else {
        const suffix = remaining > 1 ? "s" : "";
        lengthElement.textContent = `Encore ${remaining} caractère${suffix}`;
    }

    updatePasswordRequirement(lengthElement, remaining === 0);
    updatePasswordRequirement(uppercaseElement, /[A-Z]/.test(password));
    updatePasswordRequirement(digitElement, /[0-9]/.test(password));
}

/**
 * Demande au serveur de valider un mot de passe.
 *
 * @param {string} password Mot de passe à vérifier.
 * @returns {Promise<boolean>} Vrai si le mot de passe est valide.
 * @throws {Error} Si la requête ou la lecture de la réponse échoue.
 */
async function validatePassword(password) {
    const url = new URL(
        "/api/account/password/validate",
        window.location.origin,
    );

    const response = await fetch(url, {
        method: "POST",
        headers: {
            "Content-Type": "application/json",
        },
        body: JSON.stringify({ password }),
    });

    if (response.status === 422) {
        return false;
    }

    if (!response.ok) {
        throw new Error(`Erreur HTTP : ${response.status}`);
    }

    const result = await response.json();

    if (typeof result.valid !== "boolean") {
        throw new Error("Réponse de validation invalide.");
    }

    return result.valid;
}

/**
 * Affiche le résultat de la validation du mot de passe.
 *
 * @param {boolean} isValid Indique si le mot de passe est valide.
 * @returns {void}
 */
function showPasswordFeedback(isValid) {
    const feedback = document.querySelector("#password-feedback");

    if (!(feedback instanceof HTMLParagraphElement)) {
        return;
    }

    if (isValid) {
        feedback.textContent = "Mot de passe valide !";
    } else {
        feedback.textContent = "";
    }
}

/**
 * Affiche une erreur lorsque la validation est indisponible.
 *
 * @returns {void}
 */
function showPasswordValidationError() {
    const feedback = document.querySelector("#password-feedback");

    if (!(feedback instanceof HTMLParagraphElement)) {
        return;
    }

    feedback.textContent = "Validation indisponible. Veuillez réessayer.";
}

/**
 * Récupère tous les champs de mot de passe présents sur la page.
 *
 * @returns {NodeListOf<HTMLInputElement>} Les champs de mot de passe.
 */
function getPasswordInputs() {
    const passwordInputs = document.querySelectorAll('input[type="password"]');

    return passwordInputs;
}

/**
 * Configure le conteneur d'un champ de mot de passe.
 *
 * @param {HTMLInputElement} passwordInput Le champ de mot de passe à configurer.
 * @returns {HTMLDivElement|null} Le conteneur du champ, ou null s'il est introuvable.
 */
function setupPasswordField(passwordInput) {
    const passwordField = passwordInput.closest("div");
    if (passwordField instanceof HTMLDivElement) {
        passwordField.classList.add("password-field");
        return passwordField;
    }
    return null;
}

/**
 * Crée les éléments du bouton permettant d'afficher ou de masquer le mot de passe.
 *
 * @returns {{toggleButton: HTMLButtonElement, toggleIcon: HTMLImageElement}}
 * Le bouton et son icône.
 */
function createPasswordToggle() {
    const toggleButton = document.createElement("button");

    toggleButton.type = "button";
    toggleButton.classList.add("password-toggle");
    toggleButton.setAttribute("aria-label", "Afficher le mot de passe");

    const toggleIcon = document.createElement("img");

    toggleIcon.classList.add("passwordIcon");
    toggleIcon.src = getPasswordIconPath("eye-on");
    toggleIcon.alt = "";

    const passwordToggle = {
        toggleButton,
        toggleIcon,
    };

    return passwordToggle;
}

/**
 * Modifie l'état du bouton selon la visibilité du mot de passe.
 *
 * @param {HTMLButtonElement} toggleButton Le bouton d'affichage du mot de passe.
 * @param {HTMLImageElement} toggleIcon L'icône du bouton.
 * @param {HTMLInputElement} passwordInput Le champ du mot de passe.
 * @returns {void}
 */
function updatePasswordToggle(toggleButton, toggleIcon, passwordInput) {
    const passwordType = togglePasswordVisibility(passwordInput);

    if (passwordType === "text") {
        toggleIcon.src = getPasswordIconPath("eye-off");
        toggleButton.setAttribute("aria-label", "Masquer le mot de passe");
    } else {
        toggleIcon.src = getPasswordIconPath("eye-on");
        toggleButton.setAttribute("aria-label", "Afficher le mot de passe");
    }
}

/**
 * Alterne le type du champ entre password et text.
 *
 * @param {HTMLInputElement} passwordInput Le champ du mot de passe.
 * @returns {string} Le nouveau type du champ.
 */
function togglePasswordVisibility(passwordInput) {
    if (passwordInput.type === "password") {
        passwordInput.type = "text";
    } else if (passwordInput.type === "text") {
        passwordInput.type = "password";
    }

    return passwordInput.type;
}

/**
 * Retourne le chemin de l'icône selon le thème actuellement appliqué.
 *
 * @param {"eye-on"|"eye-off"} iconName Le nom de l'icône à utiliser.
 * @returns {string} Le chemin de l'icône correspondant au thème actuel.
 */
function getPasswordIconPath(iconName) {
    const themeStylesheet = document.querySelector("#theme-stylesheet");

    const isDarkTheme =
        themeStylesheet instanceof HTMLLinkElement &&
        themeStylesheet.href.includes("dark-theme.css");

    return isDarkTheme
        ? `/static/icons/Login/dark-theme/${iconName}-dark.svg`
        : `/static/icons/Login/light-theme/${iconName}-light.svg`;
}

export {
    getPasswordInputs,
    setupPasswordField,
    createPasswordToggle,
    updatePasswordToggle,
    togglePasswordVisibility,
    getPasswordIconPath,
};
