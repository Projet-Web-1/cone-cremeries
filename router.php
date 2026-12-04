<?php
// Serveur local : php -S localhost:8002 router.php
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/');
$root = realpath(__DIR__);
$public = realpath(__DIR__ . '/public');
$file = str_contains($path, "\0") ? false : realpath(__DIR__ . $path);

if (
    str_contains($path, "\0") || str_contains($path, '\\') ||
    preg_match('~(?:^|/)\.~', $path) ||
    preg_match('~^/(?:database|vendor|node_modules|controllers|models|providers|routes|views|templates|Doc|tests)(?:/|$)~i', $path)
) {
    http_response_code(403);
    exit('Accès interdit.');
}

if (str_starts_with($path, '/public/')) {
    if (
        $file !== false && $public !== false &&
        str_starts_with($file, $public . DIRECTORY_SEPARATOR) && is_file($file) &&
        preg_match('/\.(?:css|js|mjs|svg|webp|png|jpe?g|gif|ico|woff2?|ttf|otf)$/i', $file)
    ) {
        return false;
    }
    http_response_code(403);
    exit('Accès interdit.');
}

if ($file !== false && $file !== $root && $path !== '/index.php') {
    http_response_code(403);
    exit('Accès interdit.');
}

require __DIR__ . '/index.php';
