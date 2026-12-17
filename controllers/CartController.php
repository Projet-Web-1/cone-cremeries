<?php

namespace App\Controllers;

use App\Models\Product;
use App\Models\Order;
use App\Models\Shop;
use App\Providers\ShopSchedule;
use App\Providers\Auth;
use App\Providers\Cart;
use App\Providers\CatalogRules;
use App\Providers\Csrf;
use App\Providers\Validator;
use App\Providers\View;
use InvalidArgumentException;

class CartController
{
    private function selectionPage(string $id, string $product, array $data = [], bool $submit = false, ?string $editKey = null): void
    {
        $sid = Validator::positiveInt($id);
        $pid = Validator::positiveInt($product);
        $model = new Product();
        $item = $sid === null || $pid === null ? null : $model->available($sid, $pid);
        if (!$item) { http_response_code(404); View::render('error', ['status' => 404]); return; }
        $user = ($submit || $editKey !== null) ? Auth::requireUser(['customer', 'owner']) : Auth::user();
        if (($submit || $editKey !== null) && $user === null) return;
        $canOrder = $user !== null && in_array($user['role'], ['customer', 'owner'], true) && $user['id'] !== (int) $item['owner_id'];
        $options = $model->options($pid, true);
        $error = null;
        $saved = $editKey === null ? null : (Cart::items($user['id'])[$editKey] ?? null);
        if ($editKey !== null && (!$canOrder || !$saved || $saved['shop_id'] !== $sid || $saved['product_id'] !== $pid)) {
            http_response_code(404); View::render('error', ['status' => 404]); return;
        }
        $chosenIds = $saved['option_ids'] ?? [];
        $quantity = $saved['quantity'] ?? 1;
        if ($submit) {
            if (!$canOrder || !Csrf::verify($data['csrf_token'] ?? null)) { http_response_code(403); View::render('error', ['status' => 403]); return; }
            try {
                $selected = CatalogRules::selection($options, $data['options'] ?? []);
                $chosenIds = array_map('intval', array_column($selected, 'id'));
                $quantity = CatalogRules::quantity($data['quantity'] ?? null);
                if ($editKey !== null) {
                    Cart::replace($user['id'], $editKey, $chosenIds, $quantity);
                    View::notify('Article modifié.');
                } else {
                    Cart::add($user['id'], $sid, $pid, $chosenIds, $quantity);
                    View::notify('Produit ajouté au panier.');
                }
                View::redirect('panier');
                return;
            } catch (InvalidArgumentException $exception) {
                http_response_code(422);
                $error = $exception->getMessage();
            }
        }
        $groups = ['size' => [], 'flavor' => [], 'topping' => []];
        foreach ($options as $option) $groups[$option['type']][] = $option + ['cents' => CatalogRules::cents($option['price_delta'])];
        $chosenIds = array_values(array_intersect($chosenIds, array_map('intval', array_column($options, 'id'))));
        $chosenTypes = array_column(array_filter($options, static fn($option) => in_array((int) $option['id'], $chosenIds, true)), 'type');
        $initialCents = CatalogRules::cents($item['price']);
        foreach ($options as $option) {
            if (in_array((int) $option['id'], $chosenIds, true)) $initialCents += CatalogRules::cents($option['price_delta']);
        }
        View::render('product-customize', [
            'product' => $item, 'groups' => $groups, 'baseCents' => CatalogRules::cents($item['price']),
            'canOrder' => $canOrder, 'csrfToken' => Csrf::token(), 'error' => $error,
            'editKey' => $editKey, 'chosenIds' => $chosenIds, 'chosenTypes' => $chosenTypes,
            'quantity' => $quantity, 'initialTotal' => CatalogRules::decimal($initialCents * $quantity),
        ]);
    }

    public function customize(string $id, string $product): void { $this->selectionPage($id, $product); }
    public function add(string $id, string $product, array $data = []): void { $this->selectionPage($id, $product, $data, true); }

    public function edit(string $key): void { $this->editLine($key, [], false); }
    public function saveLine(string $key, array $data = []): void { $this->editLine($key, $data, true); }

    private function editLine(string $key, array $data, bool $submit): void
    {
        $user = Auth::requireUser(['customer', 'owner']);
        if (!$user) return;
        $line = Cart::items($user['id'])[$key] ?? null;
        if (!$line) { http_response_code(404); View::render('error', ['status' => 404]); return; }
        $this->selectionPage((string) $line['shop_id'], (string) $line['product_id'], $data, $submit, $key);
    }

    private function render(int $userId, ?string $error = null, mixed $pickup = null): void
    {
        $summary = Cart::summary($userId, new Product());
        $slots = [];
        $timezone = null;
        if ($summary['valid']) {
            $shops = new Shop();
            $shop = $shops->findActiveById($summary['shop']['id']);
            $timezone = $shop['timezone'] ?? null;
            $slots = ShopSchedule::pickupSlots($shops->hours($summary['shop']['id']), $timezone);
        }
        View::render('cart', $summary + [
            'checkoutToken' => Cart::checkoutToken($userId, $summary),
            'csrfToken' => Csrf::token(), 'error' => $error,
            'pickupSlots' => $slots, 'pickupTimezone' => $timezone,
            'selectedPickup' => is_string($pickup) ? $pickup : '',
            'removedLines' => Cart::removedSummary($userId, new Product()),
        ]);
    }

    public function index(): void
    {
        $user = Auth::requireUser(['customer', 'owner']);
        if ($user) $this->render($user['id']);
    }

    public function update(array $data = []): void
    {
        $user = Auth::requireUser(['customer', 'owner']);
        if (!$user) return;
        if (!Csrf::verify($data['csrf_token'] ?? null)) { http_response_code(403); View::render('error', ['status' => 403]); return; }
        try {
            switch ($data['action'] ?? '') {
                case 'update': Cart::change($user['id'], $data['key'] ?? null, $data['quantity'] ?? null); break;
                case 'remove': Cart::remove($user['id'], $data['key'] ?? null); break;
                case 'clear': Cart::discard($user['id']); break;
                case 'restore': Cart::restore($user['id'], $data['key'] ?? null, new Product()); break;
                default: throw new InvalidArgumentException('Action invalide.');
            }
        } catch (InvalidArgumentException $error) {
            http_response_code(422); $this->render($user['id'], $error->getMessage()); return;
        }
        View::notify('Panier actualisé.');
        View::redirect('panier');
    }

    public function checkout(array $data = []): void
    {
        $user = Auth::requireUser(['customer', 'owner']);
        if (!$user) return;
        if (!Csrf::verify($data['csrf_token'] ?? null)) {
            http_response_code(403); View::render('error', ['status' => 403]); return;
        }
        $token = $data['checkout_token'] ?? null;
        if (!is_string($token) || !preg_match('/\A[a-f0-9]{64}\z/', $token)) {
            http_response_code(422); $this->render($user['id'], 'Validation invalide. Vérifie ton panier.'); return;
        }
        $model = new Order();
        // Une requête répétée ouvre le reçu existant sans toucher à un nouveau panier.
        $existing = $model->existingCheckout($user['id'], $token);
        $fingerprint = Cart::checkoutFingerprint($user['id'], $token);
        if ($existing !== null) {
            if ($fingerprint !== null) Cart::clear($user['id']);
            View::redirect('account/orders/' . $existing);
            return;
        }
        if ($fingerprint === null) {
            http_response_code(422); $this->render($user['id'], 'Le panier a changé. Vérifie-le avant de confirmer.'); return;
        }
        try {
            $id = $model->place($user['id'], $token, Cart::items($user['id']), $fingerprint, $data['pickup_at'] ?? '');
        } catch (InvalidArgumentException $error) {
            http_response_code(422); $this->render($user['id'], $error->getMessage(), $data['pickup_at'] ?? null); return;
        }
        Cart::clear($user['id']);
        View::notify('Commande envoyée à la crèmerie. Paiement sur place.');
        View::redirect('account/orders/' . $id);
    }
}
