<?php

namespace App\Controllers;

use App\Providers\View;

class AuthController
{
    /**
     * Affiche le formulaire de connexion sur la route GET /se-connecter.
     *
     * @return void
     */
    public function showLogin(): void
    {
        View::render('login');
    }

    /**
     * Affiche le formulaire de connexion sur la route GET /se-connecter.
     *
     * @return void
     */
    public function showRegister(): void
    {
        View::render('register');
    }
}
