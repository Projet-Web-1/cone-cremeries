<?php

namespace App\Controllers;

use App\Models\Order;
use App\Models\Shop;
use App\Providers\Auth;
use App\Providers\Csrf;
use App\Providers\Validator;
use App\Providers\View;
use InvalidArgumentException;

class ShopOrderController
{
    private function context(string $id): ?array
    {
        $user = Auth::requireUser(['owner', 'admin']);
        if (!$user) return null;
        $sid = Validator::positiveInt($id);
        // Les commandes déjà reçues restent accessibles après archivage.
        $shop = $sid === null ? null : (new Shop())->findManageableById($sid, $user['id'], true);
        if (!$shop) {
            http_response_code(404);
            View::render('error', ['status' => 404]);
            return null;
        }
        return [$shop, $user];
    }

    public function index(string $id, array $data = []): void
    {
        $context = $this->context($id);
        if (!$context) return;
        $shop = $context[0];
        $statuses = ['pending'=>'En attente', 'confirmed'=>'Confirmée', 'preparing'=>'En préparation', 'ready'=>'Prête', 'completed'=>'Terminée', 'cancelled'=>'Annulée'];
        $status = is_string($data['status'] ?? null) && isset($statuses[$data['status']]) ? $data['status'] : '';
        $model = new Order();
        View::render('shop-orders', [
            'shop' => $shop, 'orders' => $model->forShop((int) $shop['id'], $status),
            'stats' => $model->statsForShop((int) $shop['id']), 'statuses' => $statuses, 'status' => $status,
        ]);
    }

    private function render(array $shop, ?int $oid, ?string $error = null): void
    {
        $order = $oid === null ? null : (new Order())->detailForShop($oid, (int) $shop['id']);
        if (!$order) {
            http_response_code(404);
            View::render('error', ['status' => 404]);
            return;
        }
        View::render('shop-order-detail', [
            'shop' => $shop, 'order' => $order, 'error' => $error,
            'nextStatuses' => Order::nextStatuses($order['status'], $order['payment_status']),
            'csrfToken' => Csrf::token(),
        ]);
    }

    public function show(string $id, string $order): void
    {
        $context = $this->context($id);
        if ($context) $this->render($context[0], Validator::positiveInt($order));
    }

    public function update(string $id, string $order, array $data = []): void
    {
        $context = $this->context($id);
        if (!$context) return;
        [$shop, $user] = $context;
        if (!Csrf::verify($data['csrf_token'] ?? null)) {
            http_response_code(403); View::render('error', ['status' => 403]); return;
        }
        $oid = Validator::positiveInt($order);
        $target = $data['status'] ?? null;
        if (!$oid || !is_string($target)) {
            http_response_code(422); $this->render($shop, $oid, 'Statut invalide.'); return;
        }
        try {
            (new Order())->updateForShop((int) $shop['id'], $oid, $user['id'], $target);
            View::notify('Statut de la commande mis à jour.');
        } catch (InvalidArgumentException $error) {
            http_response_code(422); $this->render($shop, $oid, $error->getMessage()); return;
        }
        View::redirect('mes-cremeries/' . $shop['id'] . '/commandes/' . $oid);
    }
}
