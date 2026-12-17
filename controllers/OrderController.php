<?php

namespace App\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Providers\Cart;
use App\Providers\Csrf;
use App\Providers\CatalogRules;
use InvalidArgumentException;
use App\Providers\Auth;
use App\Providers\Validator;
use App\Providers\View;

class OrderController
{
    public function index(): void
    {
        header('Cache-Control: no-store');
        $user = Auth::requireUser(['customer', 'owner']);
        if ($user === null) {
            return;
        }
        View::render('account-orders', [
            'orders' => (new Order())->forCustomer($user['id']),
            'removedLines' => Cart::removedSummary($user['id'], new Product()),
            'csrfToken' => Csrf::token(),
        ]);
    }

    public function show(string $id): void
    {
        header('Cache-Control: no-store');
        $user = Auth::requireUser(['customer', 'owner']);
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
        View::render('account-order-detail', ['order' => $order, 'csrfToken' => Csrf::token()]);
    }

    public function reorder(string $id, array $data = []): void
    {
        $user = Auth::requireUser(['customer', 'owner']);
        if (!$user) return;
        if (!Csrf::verify($data['csrf_token'] ?? null)) {
            http_response_code(403); View::render('error', ['status' => 403]); return;
        }
        $orderId = Validator::positiveInt($id);
        $order = $orderId === null ? null : (new Order())->detailForCustomer($orderId, $user['id']);
        if (!$order) { http_response_code(404); View::render('error', ['status' => 404]); return; }
        try {
            if (!in_array($order['status'], ['completed', 'cancelled'], true)) throw new InvalidArgumentException('Cette commande est encore en cours.');
            $products = new Product();
            $lines = [];
            foreach ($order['items'] as $item) {
                $pid = (int) $item['product_id'];
                $sid = (int) $order['shop_id'];
                if (!$pid || !$products->available($sid, $pid)) throw new InvalidArgumentException('Un produit de cette commande n’est plus disponible.');
                $options = $products->options($pid, true);
                $ids = [];
                // L'historique conserve les noms/types, pas les identifiants d'options.
                foreach ($item['options'] as $saved) {
                    $matches = array_values(array_filter($options, static fn(array $option) =>
                        $option['name'] === $saved['option_name'] && $option['type'] === $saved['option_type']));
                    if (count($matches) !== 1) throw new InvalidArgumentException('Une ancienne option n’est plus disponible. Consulte le menu actuel.');
                    $ids[] = (int) $matches[0]['id'];
                }
                CatalogRules::selection($options, $ids);
                $lines[] = ['shop_id' => $sid, 'product_id' => $pid, 'option_ids' => $ids,
                    'quantity' => CatalogRules::quantity($item['quantity'])];
            }
            Cart::addMany($user['id'], $lines, $products);
        } catch (InvalidArgumentException $error) {
            http_response_code(422);
            View::render('account-order-detail', ['order' => $order, 'csrfToken' => Csrf::token(), 'reorderError' => $error->getMessage()]);
            return;
        }
        View::notify('Articles ajoutés au panier aux prix actuels. Vérifie-les avant de commander.');
        View::redirect('panier');
    }
}
