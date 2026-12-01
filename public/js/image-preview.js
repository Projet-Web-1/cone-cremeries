class ImagePreview extends HTMLElement {
    #initialized = false;

    constructor() {
        super();
    }

    /**
     * Installe l’écouteur et affiche l’aperçu à la première connexion.
     * @returns {void}
     */
    connectedCallback() {
        if (this.#initialized) return;

        const urlInput = this.querySelector("input[type=url]");
        if (!urlInput) return;

        this.#initialized = true;

        urlInput.addEventListener("change", () => {
            this.updateImagePreview(urlInput);
        });

        this.updateImagePreview(urlInput);
    }

    /**
     * Affiche un message d’erreur sous un champ URL.
     *
     * @param {HTMLInputElement} imageUrlInput Champ URL concerné.
     * @param {string} errorText Message à afficher.
     * @returns {void}
     */
    showImageUrlError(imageUrlInput, errorText) {
        this.removeImageUrlError();

        const errorElement = document.createElement("p");

        errorElement.textContent = errorText;
        errorElement.dataset.imageUrlError = "";
        errorElement.setAttribute("role", "alert");

        imageUrlInput.setAttribute("aria-invalid", "true");
        imageUrlInput.after(errorElement);
    }

    /**
     * Valide une adresse d’image et met à jour son aperçu.
     *
     * @param {HTMLInputElement} imageUrlInput Champ contenant l’adresse.
     * @returns {Promise<void>}
     */
    async updateImagePreview(imageUrlInput) {
        const previousRequestNumber = Number(
            imageUrlInput.dataset.previewRequestNumber ?? "0",
        );
        const requestNumber = previousRequestNumber + 1;

        imageUrlInput.dataset.previewRequestNumber = String(requestNumber);

        this.removeImagePreview();
        this.removeImageUrlError();
        imageUrlInput.removeAttribute("aria-invalid");

        const imageUrl = imageUrlInput.value.trim();

        if (imageUrl === "") {
            return;
        }
        if (!imageUrlInput.validity.valid) {
            this.showImageUrlError(
                imageUrlInput,
                "Veuillez saisir une adresse URL valide.",
            );
            return;
        }
        let parsedUrl;

        try {
            parsedUrl = new URL(imageUrl);
        } catch (error) {
            this.showImageUrlError(
                imageUrlInput,
                "Veuillez saisir une adresse URL valide.",
            );
            return;
        }

        if (parsedUrl.protocol !== "http:" && parsedUrl.protocol !== "https:") {
            this.showImageUrlError(
                imageUrlInput,
                "L'adresse doit commencer par http:// ou https://.",
            );
            return;
        }

        const previewImage = document.createElement("img");

        previewImage.src = parsedUrl.href;
        previewImage.alt = this.dataset.previewAlt ?? "Aperçu de l’image";
        previewImage.dataset.imagePreview = "";

        try {
            await previewImage.decode();

            const latestRequestNumber = Number(
                imageUrlInput.dataset.previewRequestNumber,
            );
            const isLatestRequest = requestNumber === latestRequestNumber;
            const isCurrentUrl = imageUrlInput.value.trim() === imageUrl;

            if (!isLatestRequest || !isCurrentUrl) {
                return;
            }

            imageUrlInput.after(previewImage);
        } catch (error) {
            const latestRequestNumber = Number(
                imageUrlInput.dataset.previewRequestNumber,
            );
            const isLatestRequest = requestNumber === latestRequestNumber;
            const isCurrentUrl = imageUrlInput.value.trim() === imageUrl;

            if (!isLatestRequest || !isCurrentUrl) {
                return;
            }
            console.error("Impossible de charger l’aperçu.", error);

            this.showImageUrlError(
                imageUrlInput,
                "Impossible de charger l’image. Vérifiez l’adresse et réessayez.",
            );
        }
    }

    /**
     * Retire l’aperçu présent dans un groupe d’image.
     *
     * @returns {void}
     */
    removeImagePreview() {
        const existingPreview = this.querySelector("[data-image-preview]");

        if (existingPreview !== null) {
            existingPreview.remove();
        }
    }

    /**
     * Retire le message d’erreur d’un groupe d’image.
     *
     * @returns {void}
     */
    removeImageUrlError() {
        const existingError = this.querySelector("[data-image-url-error]");

        if (existingError !== null) {
            existingError.remove();
        }
    }
}
customElements.define("image-preview", ImagePreview);
