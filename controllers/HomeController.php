<?php

namespace App\Controllers;

use App\Models\Shop;
use App\Providers\View;

class HomeController
{
    public function index(): void
    {
        $shopModel = new Shop();
        $shops = $shopModel->findActive();

        View::render('home', ['shops' => $shops]);
    }
}
