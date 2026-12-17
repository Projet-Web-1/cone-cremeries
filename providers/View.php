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
            'home' => 'home',
            'profile', 'profile-edit' => 'profile',
            'account-orders', 'account-order-detail' => 'orders',
            'cart' => 'cart',
            'shop-orders', 'shop-order-detail' => 'shop-orders',
            'favorites' => 'favorites',
            'owned-shops', 'owner-shop-edit', 'owner-menu-categories', 'owner-products', 'owner-shop-settings' => 'shops',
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
        if ($isAuthenticated) {
            header('Cache-Control: private, no-store');
        }
        $twig->addGlobal('currentUser', $currentUser);
        $twig->addGlobal(
            'isOwner',
            $isAuthenticated && $currentUser['role'] === 'owner'
        );
        $twig->addGlobal('isAuthenticated', $isAuthenticated);
        $twig->addGlobal('cartCount', $isAuthenticated ? Cart::count($currentUser['id']) : 0);
        $twig->addGlobal('fallbackImage', ASSET . '/assets/images/Creme_Glace/3_Boule/hero-pistache.webp');
        $twig->addFunction(new \Twig\TwigFunction('image_src', static function (?string $url): string {
            if (!$url) return ASSET . '/assets/images/Creme_Glace/3_Boule/hero-pistache.webp';
            return str_starts_with($url, '/public/assets/') ? BASE . $url : $url;
        }));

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