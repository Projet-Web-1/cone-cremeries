<?php

namespace App\Controllers;

use App\Models\Order;
use App\Providers\Auth;
use App\Providers\Validator;
use App\Providers\View;

class OrderController
{
    public function index(): void
    {
        header('Cache-Control: no-store');
        $user = Auth::requireUser(['customer']);
        if ($user === null) {
            return;
        }
        View::render('account-orders', ['orders' => (new Order())->forCustomer($user['id'])]);
    }

    public function show(string $id): void
    {
        header('Cache-Control: no-store');
        $user = Auth::requireUser(['customer']);
        if ($user === null) {
            return;
        }
        $orderId = Validator::positiveInt($id);
        $order = $orderId === null ? null : (new Order())->detailForCustomer($orderId, $user['id']);
        if ($order === null) {
            // Même réponse si la commande n'existe pas ou appartient à quelqu'un d'autre.
            http_response_code(404);
            View::render('error', ['status' => 404]);
            return;
        }
        View::render('account-order-detail', ['order' => $order]);
    }
}
