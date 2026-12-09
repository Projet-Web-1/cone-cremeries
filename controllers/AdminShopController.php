<?php

namespace App\Controllers;

use App\Models\Shop;
use App\Providers\Auth;
use App\Providers\View;

class AdminShopController
{
    public function index(): void
    {
        $currentUser = Auth::user();

        if ($currentUser === null) {
            View::redirect('se-connecter');
            return;
        }

        if (($currentUser['role'] ?? null) !== 'admin') {
            http_response_code(403);
            View::render('error', ['status' => 403]);
            return;
        }

        View::render('admin-shops', [
            'shops' => (new Shop())->listForAdmin(),
        ]);
    }
}
