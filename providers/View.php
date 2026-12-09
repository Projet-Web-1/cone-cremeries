<?php

namespace App\Providers;

use Twig\Loader\FilesystemLoader;
use Twig\Environment;

class View
{
    static public function render(string $template, $data = [])
    {
        $loader = new FilesystemLoader([
            dirname(__DIR__) . '/views',
            dirname(__DIR__) . '/templates',
        ]);
        $twig = new Environment($loader);
        $twig->addGlobal('asset', ASSET);
        $twig->addGlobal('base', BASE);
        $currentUser = $template === 'error' && ($data['status'] ?? null) === 500
            ? null : Auth::user();
        $isAuthenticated = $currentUser !== null;
        $twig->addGlobal('currentUser', $currentUser);
        $twig->addGlobal(
            'isOwner',
            $isAuthenticated && ($_SESSION['user_role'] ?? null) === 'owner'
        );
        $twig->addGlobal('isAuthenticated', $isAuthenticated);

        if ($isAuthenticated) {
            $twig->addGlobal('logoutCsrfToken', Csrf::token());
        }
        echo $twig->render($template . ".php", $data);
    }

    static public function redirect(string $url)
    {
        header('location:' . BASE . '/' . $url);
    }
}
