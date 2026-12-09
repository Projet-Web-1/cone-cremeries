function main() {
    const imageSections = document.querySelectorAll('.owner-shop-form__image');

    for (const imageSection of imageSections) {
        const purpose = imageSection.querySelector('.owner-shop-form__image-purpose');
        const decorativeOption = purpose?.querySelector('input[value="decorative"]');
        const description = imageSection.querySelector('input[name^="image_alts["]');

        if (!purpose || !decorativeOption || !description) {
            continue;
        }

        function syncDescription() {
            const isDecorative = decorativeOption.checked;

            description.disabled = isDecorative;

            if (isDecorative) {
                description.value = '';
            }
        }

        purpose.addEventListener('change', syncDescription);
        syncDescription();
    }
}

main();