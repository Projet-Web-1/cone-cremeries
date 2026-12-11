class ImagePreview extends HTMLElement {
    #initialized = false;
    #timer;
    #revision = 0;

    connectedCallback() {
        if (this.#initialized) {
            return;
        }

        const input = this.querySelector('[data-image-url], input[type="url"]');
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
            input.setCustomValidity('');
            if (value) {
                try {
                    const local = /^\/public\/assets\/images\/[a-z0-9_./ -]+\.(webp|jpe?g|png|gif)$/i.test(value);
                    const url = local ? new URL(value, window.location.origin) : new URL(value);
                    if (!['http:', 'https:'].includes(url.protocol) || (local && !url.pathname.startsWith('/public/assets/images/'))) throw new Error('URL invalide');
                } catch {
                    input.setCustomValidity('Entre une URL HTTP(S) ou une image locale valide.');
                    status.textContent = 'Entre une adresse URL valide.';
                    return;
                }
                this.#timer = setTimeout(() => this.#load(value, revision, preview, status), 250);
            }
        };

        input.addEventListener('input', update);
        update();
    }

    async #load(value, revision, preview, status) {
        let url;

        try {
            const local = /^\/public\/assets\/images\/[a-z0-9_./ -]+\.(webp|jpe?g|png|gif)$/i.test(value);
            url = local ? new URL(value, window.location.origin) : new URL(value);
            if (local && !url.pathname.startsWith('/public/assets/images/')) throw new Error('Chemin invalide');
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