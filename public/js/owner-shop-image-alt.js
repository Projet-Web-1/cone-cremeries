function main() {
    const imageSections = document.querySelectorAll('.owner-shop-form__image');

    for (const imageSection of imageSections) {
        const purpose = imageSection.querySelector('.owner-shop-form__image-purpose');
        const decorativeOption = purpose?.querySelector('input[value="decorative"]');
        const description = imageSection.querySelector('input[name^="image_alts["]');

        if (!purpose || !decorativeOption || !description) {
            continue;
        }

        const url = imageSection.querySelector('[data-image-url]');
        function syncDescription() {
            const isDecorative = decorativeOption.checked;

            description.disabled = imageSection.hidden || isDecorative;
            const hasUrl = !imageSection.hidden && Boolean(url?.value.trim());
            description.required = hasUrl && !isDecorative && Boolean(purpose.querySelector('input[value="informative"]:checked'));
            for (const radio of purpose.querySelectorAll('input[type="radio"]')) radio.required = hasUrl;

            if (isDecorative) {
                description.value = '';
            }
        }

        purpose.addEventListener('change', syncDescription);
        url?.addEventListener('input', syncDescription);
        syncDescription();
    }
}

main();