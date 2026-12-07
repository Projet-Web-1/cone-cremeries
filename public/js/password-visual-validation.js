/**
 * Éléments HTML utilisés pour la validation visuelle du mot de passe.
 * Pour Indformations sur fonctionnement voir : cone-cremeries-ressources/07-Documentations/Pack_&_Fonctionnement/JS/password-visual-validation.js
 * @typedef {Object} PasswordValidationFields
 * @property {HTMLInputElement|null} passwordInput - Champ du mot de passe.
 * @property {HTMLElement|null} lowercaseRequirement - Indicateur du critère de la minuscule.
 * @property {HTMLElement|null} uppercaseRequirement - Indicateur du critère de la majuscule.
 * @property {HTMLElement|null} digitRequirement - Indicateur du critère du chiffre.
 * @property {HTMLElement|null} minLengthRequirement - Indicateur du minimum de huit caractères.
 * @property {HTMLElement|null} requirementsPanel - Bloc qui contient les critères.
 */
main();
/**
 * Initialise la validation visuelle du mot de passe.
 * @returns {void}
 */
function main() {
    const elements = getPasswordValidationElements();
    bindPasswordValidationEvents(elements);
}

/**
 * Récupère le champ du mot de passe et les éléments qui affichent les critères.
 * @returns {PasswordValidationFields} Les éléments trouvés dans la page.
 */
function getPasswordValidationElements() {
    const passwordInput = document.querySelector('#password_hash');
    const lowercaseRequirement = document.querySelector(
        '#lowercaseRequirement',
    );
    const uppercaseRequirement = document.querySelector(
        '#uppercaseRequirement',
    );
    const digitRequirement = document.querySelector('#digitRequirement');
    const minLengthRequirement = document.querySelector(
        '#minLengthRequirement',
    );
    const symbolRequirement = document.querySelector('#symbolRequirement');
    const requirementsPanel = document.querySelector('#requirementsPanel');
    const confirmationInput = document.querySelector('#password-confirmation');
    const matchStatus = document.querySelector('#password-match-status');
    const elements = {
        passwordInput: passwordInput,
        lowercaseRequirement: lowercaseRequirement,
        uppercaseRequirement: uppercaseRequirement,
        digitRequirement: digitRequirement,
        minLengthRequirement: minLengthRequirement,
        requirementsPanel: requirementsPanel,
        symbolRequirement: symbolRequirement,
        confirmationInput: confirmationInput,
        matchStatus: matchStatus,
    };
    return elements;
}

/**
 * Affiche les critères quand le champ reçoit le focus, les masque quand
 * il le perd et les met à jour quand la valeur du champ change.
 *
 * @param {PasswordValidationFields} elements - Les éléments du formulaire.
 * @returns {void}
 */
function bindPasswordValidationEvents(elements) {
    const passwordInput = elements.passwordInput;
    const requirementsPanel = elements.requirementsPanel;
    const confirmationInput = elements.confirmationInput;

    passwordInput.addEventListener('focus', () => {
        updatePasswordRequirements(elements);
        requirementsPanel.hidden = false;
    });

    passwordInput.addEventListener('blur', () => {
        requirementsPanel.hidden = true;
    });

    passwordInput.addEventListener('input', () => {
        updatePasswordRequirements(elements);
        updatePasswordMatch(elements);
    });

    confirmationInput.addEventListener('focus', () => {
        updatePasswordMatch(elements);
    });

    confirmationInput.addEventListener('input', () => {
        updatePasswordMatch(elements);
    });

    confirmationInput.addEventListener('blur', () => {
        elements.matchStatus.textContent = '';
    });
}

/**
 * Vérifie que la valeur actuelle contient une minuscule, une majuscule,
 * un chiffre et au moins huit caractères, puis met à jour chaque indicateur.
 *
 * @param {PasswordValidationFields} elements - Le champ et ses indicateurs.
 * @returns {void}
 */
function updatePasswordRequirements(elements) {
    const passwordInput = elements.passwordInput;
    const lowercaseRequirement = elements.lowercaseRequirement;
    const uppercaseRequirement = elements.uppercaseRequirement;
    const digitRequirement = elements.digitRequirement;
    const minLengthRequirement = elements.minLengthRequirement;
    const symbolRequirement = elements.symbolRequirement;

    const lowercasePattern = /[a-z]/g;
    const uppercasePattern = /[A-Z]/g;
    const digitPattern = /[0-9]/g;
    const symbolPattern = /[!@#$%?&*()]/;

    if (passwordInput.value.match(lowercasePattern)) {
        lowercaseRequirement.classList.remove('invalid');
        lowercaseRequirement.classList.add('valid');
    } else {
        lowercaseRequirement.classList.remove('valid');
        lowercaseRequirement.classList.add('invalid');
    }
    if (passwordInput.value.match(uppercasePattern)) {
        uppercaseRequirement.classList.remove('invalid');
        uppercaseRequirement.classList.add('valid');
    } else {
        uppercaseRequirement.classList.remove('valid');
        uppercaseRequirement.classList.add('invalid');
    }
    if (passwordInput.value.match(digitPattern)) {
        digitRequirement.classList.remove('invalid');
        digitRequirement.classList.add('valid');
    } else {
        digitRequirement.classList.remove('valid');
        digitRequirement.classList.add('invalid');
    }
    if (passwordInput.value.length >= 8) {
        minLengthRequirement.classList.remove('invalid');
        minLengthRequirement.classList.add('valid');
    } else {
        minLengthRequirement.classList.remove('valid');
        minLengthRequirement.classList.add('invalid');
    }
    if (symbolPattern.test(passwordInput.value)) {
        symbolRequirement.classList.remove('invalid');
        symbolRequirement.classList.add('valid');
    } else {
        symbolRequirement.classList.remove('valid');
        symbolRequirement.classList.add('invalid');
    }
}
function updatePasswordMatch(elements) {
    const { passwordInput, confirmationInput, matchStatus } = elements;

    if (!confirmationInput.matches(':focus')) {
        return;
    }

    const hasConfirmation = confirmationInput.value !== '';
    const passwordsMatch = passwordInput.value === confirmationInput.value;

    matchStatus.classList.toggle('valid', hasConfirmation && passwordsMatch);
    matchStatus.classList.toggle('invalid', hasConfirmation && !passwordsMatch);

    if (!hasConfirmation) {
        matchStatus.textContent =
            'Les deux mots de passe doivent être identiques.';
        return;
    }

    matchStatus.textContent = passwordsMatch
        ? 'Les mots de passe correspondent.'
        : 'Les mots de passe ne correspondent pas.';
}
