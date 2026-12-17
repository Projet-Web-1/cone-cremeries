<?php

namespace App\Controllers;

use App\Models\Shop;
use App\Providers\Auth;
use App\Providers\AdminFilters;
use App\Providers\View;

class AdminShopController
{
    public function index(array $data = []): void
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

        $filters = AdminFilters::normalize($data, true);
        $result = (new Shop())->pageForAdmin($filters);
        $filters['page'] = $result['pagination']['page'];
        View::render('admin-shops', [
            'shops' => $result['items'],
            'filters' => $filters,
            'pagination' => $result['pagination'],
            'restoreCsrfToken' => \App\Providers\Csrf::token(),
        ]);
    }
}
