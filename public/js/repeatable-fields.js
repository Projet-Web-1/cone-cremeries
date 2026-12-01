class RepeatableFields extends HTMLElement {
    static observedAttributes = ['data-add-label', 'data-remove-label'];
    #initialized = false;

    constructor() {
        super();
    }
    /**
     * Initialise les groupes et installe les boutons lors de la première connexion.
     * @returns {void}
     */
    connectedCallback() {
        if (this.#initialized) return;

        const fieldset = this.querySelector('fieldset');
        if (!fieldset) return;

        const groups = fieldset.querySelectorAll(
            ':scope > [data-repeatable-group]',
        );
        if (groups.length === 0) return;

        this.initializeGroups(groups);
        this.#initialized = true;

        const addLabel = this.dataset.addLabel ?? 'Ajouter un groupe';
        const addButton = this.createImageButton(addLabel, 'add');
        fieldset.append(addButton);

        this.updateAddButtonVisibility(groups, addButton);

        addButton.addEventListener('click', () => {
            this.showNextImageGroup(groups);
            this.updateAddButtonVisibility(groups, addButton);
        });

        const removeLabel = this.dataset.removeLabel ?? 'Supprimer ce groupe';
        this.addRemoveButtons(groups, removeLabel, addButton);
    }

    /**
     * Actualise le libellé du bouton lorsque sa configuration change.
     * @param {string} name Nom de l’attribut modifié.
     * @param {string|null} oldValue Ancienne valeur.
     * @param {string|null} newValue Nouvelle valeur.
     * @returns {void}
     */
    attributeChangedCallback(name, oldValue, newValue) {
        if (oldValue === newValue) return;

        if (name === 'data-add-label') {
            const addButton = this.querySelector('[data-action="add-image"]');
            if (!addButton) return;

            addButton.textContent = newValue ?? 'Ajouter un groupe';
        }

        if (name === 'data-remove-label') {
            const removeButtons = this.querySelectorAll(
                '[data-action="remove-image"]',
            );

            removeButtons.forEach((button) => {
                button.textContent = newValue ?? 'Supprimer ce groupe';
            });
        }
    }

    /**
     * Copie les valeurs d’un groupe d’image vers un autre.
     * @param {HTMLDivElement} sourceGroup Groupe source.
     * @param {HTMLDivElement} destinationGroup Groupe de destination.
     * @returns {void}
     */
    copyImageGroupValues(sourceGroup, destinationGroup) {
        const sourceInputs = sourceGroup.querySelectorAll('input');
        const destinationInputs = destinationGroup.querySelectorAll('input');

        destinationInputs.forEach((destinationInput, inputIndex) => {
            const sourceInput = sourceInputs[inputIndex];

            if (sourceInput === undefined) {
                destinationInput.value = '';
                return;
            }
            destinationInput.value = sourceInput.value;
        });
    }

    /**
     * Met à jour la visibilité du bouton d’ajout.
     * @param {NodeListOf<HTMLDivElement>} imageGroups Groupes d’images.
     * @param {HTMLButtonElement} addButton Bouton d’ajout.
     * @returns {void}
     */
    updateAddButtonVisibility(imageGroups, addButton) {
        const imageGroupsArray = Array.from(imageGroups);
        const hasHiddenImageGroup = imageGroupsArray.some(
            (imageGroup) => imageGroup.hidden,
        );

        addButton.hidden = !hasHiddenImageGroup;
    }

    /**
     * Affiche le premier groupe d’image masqué.
     * @param {NodeListOf<HTMLDivElement>} imageGroups Groupes d’images.
     * @returns {void}
     */
    showNextImageGroup(imageGroups) {
        const imageGroupsArray = Array.from(imageGroups);
        const hiddenImageGroup = imageGroupsArray.find(
            (nextGroupImage) => nextGroupImage.hidden,
        );

        if (hiddenImageGroup !== undefined) {
            hiddenImageGroup.hidden = false;
        }
    }

    /**
     * Masque les groupes vides, sauf ceux déclarés fixes.
     * @param {NodeListOf<HTMLElement>} groups Groupes de champs à initialiser.
     * @returns {void}
     */
    initializeGroups(groups) {
        groups.forEach((group) => {
            const isFixed = group.hasAttribute('data-repeatable-fixed');
            group.hidden = !isFixed && !this.hasValues(group);
        });
    }

    /**
     * Indique si au moins un champ input du groupe contient une valeur non vide.
     * @param {HTMLElement} group Groupe de champs à vérifier.
     * @returns {boolean} Vrai si un champ contient une valeur après retrait des espaces aux extrémités.
     */
    hasValues(group) {
        const inputs = group.querySelectorAll('input');
        const inputsArray = Array.from(inputs);

        return inputsArray.some((input) => input.value.trim() !== '');
    }

    /**
     * Crée un bouton d’action pour les groupes d’images.
     * @param {string} buttonLabel Texte affiché dans le bouton.
     * @param {string} actionName Nom de l’action du bouton.
     * @returns {HTMLButtonElement} Bouton d’action créé.
     */
    createImageButton(buttonLabel, actionName) {
        const imageButton = document.createElement('button');

        imageButton.type = 'button';
        imageButton.textContent = buttonLabel;
        imageButton.dataset.action = `${actionName}-image`;

        return imageButton;
    }

    /**
     * Ajoute un bouton de suppression aux groupes facultatifs.
     * @param {NodeListOf<HTMLElement>} groups Groupes de champs.
     * @param {string} buttonLabel Texte des boutons.
     * @param {HTMLButtonElement} addButton Bouton d’ajout.
     * @returns {void}
     */
    addRemoveButtons(groups, buttonLabel, addButton) {
        groups.forEach((group) => {
            if (group.hasAttribute('data-repeatable-fixed')) return;

            const removeButton = this.createImageButton(buttonLabel, 'remove');
            group.append(removeButton);

            removeButton.addEventListener('click', () => {
                this.removeGroup(group, groups);
                this.updateAddButtonVisibility(groups, addButton);
            });
        });
    }

    /**
     * Retire les valeurs d’un groupe et décale les groupes facultatifs suivants.
     * @param {HTMLElement} group Groupe à supprimer.
     * @param {NodeListOf<HTMLElement>} groups Groupes de champs.
     * @returns {void}
     */
    removeGroup(group, groups) {
        const optionalGroups = Array.from(groups).filter(
            (currentGroup) =>
                !currentGroup.hasAttribute('data-repeatable-fixed'),
        );

        const removedIndex = optionalGroups.indexOf(group);
        if (removedIndex === -1) return;

        const lastIndex = optionalGroups.length - 1;

        for (let index = removedIndex; index < lastIndex; index++) {
            const currentGroup = optionalGroups[index];
            const nextGroup = optionalGroups[index + 1];

            this.copyImageGroupValues(nextGroup, currentGroup);
            currentGroup.hidden = nextGroup.hidden;
            this.notifyChanges(currentGroup);
        }

        this.hideGroup(optionalGroups[lastIndex]);
    }

    /**
     * Vide et masque un groupe.
     * @param {HTMLElement} group Groupe à masquer.
     * @returns {void}
     */
    hideGroup(group) {
        const inputs = group.querySelectorAll('input');

        inputs.forEach((input) => {
            input.value = '';
            input.removeAttribute('aria-invalid');
        });

        group.hidden = true;
        this.notifyChanges(group);
    }

    /**
     * Signale les changements de valeurs effectués par le composant.
     * @param {HTMLElement} group Groupe dont les champs ont changé.
     * @returns {void}
     */
    notifyChanges(group) {
        const inputs = group.querySelectorAll('input');

        inputs.forEach((input) => {
            input.dispatchEvent(new Event('change', { bubbles: true }));
        });
    }
}
customElements.define('repeatable-fields', RepeatableFields);
