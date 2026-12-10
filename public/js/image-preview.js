class ImagePreview extends HTMLElement {
    #initialized = false;
    #timer;
    #revision = 0;

    connectedCallback() {
        if (this.#initialized) {
            return;
        }

        const input = this.querySelector('input[type="url"]');
        const preview = this.querySelector('[data-image-preview]');
        const status = this.querySelector('[data-image-status]');

        if (!input || !preview || !status) {
            return;
        }

        this.#initialized = true;

        const update = () => {
            const revision = ++this.#revision;

            clearTimeout(this.#timer);
            preview.replaceChildren();
            status.textContent = '';

            const value = input.value.trim();
            if (value) {
                this.#timer = setTimeout(() => this.#load(value, revision, preview, status), 250);
            }
        };

        input.addEventListener('input', update);
        update();
    }

    async #load(value, revision, preview, status) {
        let url;

        try {
            url = new URL(value);
        } catch {
            status.textContent = 'Entre une adresse URL valide.';
            return;
        }

        if (url.protocol !== 'http:' && url.protocol !== 'https:') {
            status.textContent = "L'adresse doit commencer par http:// ou https://.";
            return;
        }

        const image = new Image();
        image.alt = this.dataset.previewAlt ?? "Aperçu de l'image";
        image.src = url.href;

        try {
            await image.decode();

            if (revision === this.#revision) {
                preview.replaceChildren(image);
            }
        } catch {
            if (revision === this.#revision) {
                status.textContent = "Impossible de charger l'image. Vérifie son adresse.";
            }
        }
    }
}

customElements.define('image-preview', ImagePreview);