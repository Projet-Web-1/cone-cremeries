function fallback(image) {
    if (!image.dataset.fallbackSrc || image.dataset.fallbackUsed === 'true') return;
    image.dataset.fallbackUsed = 'true';
    image.src = image.dataset.fallbackSrc;
    if (image.alt) image.alt = 'Illustration de crème glacée';
}

document.addEventListener('error', event => {
    if (event.target instanceof HTMLImageElement) fallback(event.target);
}, true);

// Les images en cache ont parfois déjà échoué avant le chargement du module.
document.querySelectorAll('img[data-fallback-src]').forEach(image => {
    if (image.complete && !image.naturalWidth) fallback(image);
});
