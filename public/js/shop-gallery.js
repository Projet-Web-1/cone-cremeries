for (const gallery of document.querySelectorAll('[data-gallery]')) {
    const photos = [...gallery.querySelectorAll('[data-gallery-photo]')];
    if (!photos.length) continue;
    const main = gallery.querySelector('[data-gallery-main]');
    const controls = gallery.querySelector('.shop-carousel__controls');
    const count = gallery.querySelector('[data-gallery-count]');
    const dots = [...gallery.querySelectorAll('[data-gallery-index]')];
    let index = 0;
    let animation;
    function show(next, direction = next >= index ? 1 : -1) {
        const target = (next + photos.length) % photos.length;
        if (target === index) return;
        index = target;
        animation?.cancel();
        main.src = photos[index].dataset.src;
        main.alt = photos[index].dataset.alt;
        if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches && main.animate) {
            animation = main.animate([
                { opacity: .45, transform: `translateX(${direction * 8}px)` },
                { opacity: 1, transform: 'translateX(0)' }
            ], { duration: 260, easing: 'ease-out' });
        }
        count.textContent = `${index + 1} / ${photos.length}`;
        photos.forEach((photo, i) => { photo.hidden = i === index; });
        dots.forEach((dot, i) => dot.setAttribute('aria-pressed', String(i === index)));
    }
    photos.forEach((photo, i) => photo.addEventListener('click', () => { show(i); controls.querySelector('[data-gallery-next]').focus(); }));
    controls.querySelector('[data-gallery-prev]').addEventListener('click', () => show(index - 1));
    controls.querySelector('[data-gallery-next]').addEventListener('click', () => show(index + 1));
    dots.forEach((dot, i) => dot.addEventListener('click', () => show(i)));
    controls.hidden = false;
}

// L'initiale reste visible si une photo de profil n'est plus accessible.
function hideBrokenReviewAvatar(image) {
    if (image.matches('img[data-review-avatar]')) image.hidden = true;
}

document.addEventListener('error', event => {
    if (event.target instanceof HTMLImageElement) hideBrokenReviewAvatar(event.target);
}, true);

for (const image of document.querySelectorAll('img[data-review-avatar]')) {
    if (image.complete && !image.naturalWidth) hideBrokenReviewAvatar(image);
}
