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
        $activeMenu = match ($template) {
            'profile', 'profile-edit' => 'profile',
            'account-orders', 'account-order-detail' => 'orders',
            'favorites' => 'favorites',
            'owned-shops', 'owner-shop-edit', 'owner-menu-categories' => 'shops',
            'owner-shop-create' => 'shop-create',
            'admin-categories' => 'admin-categories',
            'admin-shops' => 'admin-shops',
            'admin-users' => 'admin-users',
            'login' => 'login',
            'register' => 'register',
            default => '',
        };
        $twig->addGlobal('activeMenu', $activeMenu);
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
        $twig->addGlobal('toastMessage', $_SESSION['toast_message'] ?? null);
        unset($_SESSION['toast_message']);
        echo $twig->render($template . ".php", $data);
    }

    // Une confirmation est affichée une seule fois après une redirection.
    static public function notify(string $message): void
    {
        $_SESSION['toast_message'] = $message;
    }

    static public function redirect(string $url)
    {
        header('location:' . BASE . '/' . $url);
    }
}
