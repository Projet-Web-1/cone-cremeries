<?php

namespace App\Models;

use App\Providers\Cart;
use App\Providers\ShopSchedule;
use InvalidArgumentException;
use Throwable;

/** Historique, validation du panier et suivi des commandes. */
class Order extends CRUD
{
    protected string $table = 'orders';

    private const SUMMARY = "SELECT o.id, o.shop_id, o.order_number, o.status, o.payment_status,
        o.created_at, o.pickup_at, s.name AS shop_name, s.timezone AS shop_timezone, p.code AS shop_province,
        COALESCE((SELECT SUM(oi.quantity * (oi.unit_price + COALESCE(opt.extra, 0)))
            FROM order_items oi
            LEFT JOIN (SELECT order_item_id, SUM(price_delta) AS extra
                       FROM order_item_options GROUP BY order_item_id) opt
                ON opt.order_item_id = oi.id
            WHERE oi.order_id = o.id), 0) AS total_amount
        FROM orders o JOIN shops s ON s.id = o.shop_id JOIN cities c ON c.id=s.city_id JOIN provinces p ON p.id=c.province_id";

    public function forCustomer(int $userId): array
    {
        $stmt = $this->prepare(self::SUMMARY . ' WHERE o.user_id = :uid ORDER BY o.created_at DESC, o.id DESC');
        $stmt->execute(['uid' => $userId]);
        return $stmt->fetchAll();
    }

    public function detailForCustomer(int $id, int $userId): ?array
    {
        return $this->detail($id, 'o.user_id', $userId);
    }

    public function forShop(int $shopId, string $status = ''): array
    {
        $sql = self::SUMMARY . ' WHERE o.shop_id = :sid';
        $params = ['sid' => $shopId];
        if (in_array($status, ['pending','confirmed','preparing','ready','completed','cancelled'], true)) {
            $sql .= ' AND o.status = :status';
            $params['status'] = $status;
        }
        $stmt = $this->prepare($sql . ' ORDER BY o.created_at DESC, o.id DESC');
        $stmt->execute($params);
        $orders = $stmt->fetchAll();
        foreach ($orders as &$order) {
            $order['pickup_datetime'] = $order['pickup_at'] ? new \DateTimeImmutable($order['pickup_at'], new \DateTimeZone('UTC')) : null;
            $order['display_timezone'] = ShopSchedule::zone($order['shop_timezone'])?->getName() ?? ShopSchedule::defaultTimezone($order['shop_province']);
        }
        unset($order);
        return $orders;
    }

    public function statsForShop(int $shopId): array
    {
        $stmt = $this->prepare("SELECT COUNT(*) AS total,
            COALESCE(SUM(status IN ('pending','confirmed','preparing','ready')), 0) AS ongoing,
            COALESCE(SUM(status='completed'), 0) AS completed,
            COALESCE(SUM(CASE WHEN payment_status='paid' AND status='completed' THEN total_amount ELSE 0 END), 0) AS paid_total
            FROM (" . self::SUMMARY . " WHERE o.shop_id = :sid) AS scoped_orders");
        $stmt->execute(['sid' => $shopId]);
        return $stmt->fetch();
    }

    public function detailForShop(int $id, int $shopId): ?array
    {
        return $this->detail($id, 'o.shop_id', $shopId);
    }

    private function detail(int $id, string $scope, int $scopeId): ?array
    {
        // $scope est fourni uniquement par les deux méthodes ci-dessus.
        $stmt = $this->prepare(self::SUMMARY . " WHERE o.id = :id AND $scope = :uid");
        $stmt->execute(['id' => $id, 'uid' => $scopeId]);
        $order = $stmt->fetch();
        if ($order === false) {
            return null;
        }

        $stmt = $this->prepare("SELECT oi.id, oi.product_id, oi.product_name, oi.quantity, oi.unit_price,
            COALESCE(opt.extra, 0) AS option_total,
            oi.quantity * (oi.unit_price + COALESCE(opt.extra, 0)) AS subtotal
            FROM order_items oi JOIN orders o ON o.id = oi.order_id
            LEFT JOIN (SELECT order_item_id, SUM(price_delta) AS extra
                       FROM order_item_options GROUP BY order_item_id) opt ON opt.order_item_id = oi.id
            WHERE o.id = :id AND $scope = :uid ORDER BY oi.id");
        $stmt->execute(['id' => $id, 'uid' => $scopeId]);
        $items = $stmt->fetchAll();

        $stmt = $this->prepare("SELECT x.order_item_id, x.option_name, x.option_type, x.price_delta
            FROM order_item_options x JOIN order_items oi ON oi.id = x.order_item_id
            JOIN orders o ON o.id = oi.order_id
            WHERE o.id = :id AND $scope = :uid ORDER BY x.id");
        $stmt->execute(['id' => $id, 'uid' => $scopeId]);
        $options = [];
        foreach ($stmt->fetchAll() as $option) {
            $options[$option['order_item_id']][] = $option;
        }
        foreach ($items as &$item) {
            $item['options'] = $options[$item['id']] ?? [];
        }
        unset($item);
        $order['pickup_datetime'] = $order['pickup_at'] ? new \DateTimeImmutable($order['pickup_at'], new \DateTimeZone('UTC')) : null;
        $order['display_timezone'] = ShopSchedule::zone($order['shop_timezone'])?->getName() ?? ShopSchedule::defaultTimezone($order['shop_province']);
        $order['items'] = $items;
        return $order;
    }

    public function existingCheckout(int $userId, string $token): ?int
    {
        $stmt = $this->prepare('SELECT id FROM orders WHERE user_id=? AND checkout_token=?');
        $stmt->execute([$userId, $token]);
        $id = $stmt->fetchColumn();
        return $id === false ? null : (int) $id;
    }

    private function rows(string $sql, array $params): array
    {
        $stmt = $this->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Crée la commande et ses instantanés dans une seule transaction.
     * Les articles et leurs prix sont relus et verrouillés côté serveur.
     */
    public function place(int $userId, string $token, array $items, string $fingerprint, mixed $requestedPickup = ''): int
    {
        if (!preg_match('/\A[a-f0-9]{64}\z/', $token)) throw new InvalidArgumentException('Validation invalide.');
        $this->beginTransaction();
        try {
            $actor = $this->rows("SELECT id, role FROM users WHERE id=? AND status='active' FOR UPDATE", [$userId])[0] ?? null;
            if (!$actor || !in_array($actor['role'], ['customer', 'owner'], true)) throw new InvalidArgumentException('Ce compte ne peut pas commander.');
            $existing = $this->existingCheckout($userId, $token);
            if ($existing !== null) {
                $this->commit();
                return $existing;
            }
            if (!$items || count($items) > 50) throw new InvalidArgumentException('Ton panier est vide ou invalide.');
            $shopId = (int) reset($items)['shop_id'];
            $shop = $this->rows('SELECT s.id, s.name, s.owner_id, s.deleted_at, s.timezone, p.code AS province_code FROM shops s JOIN cities c ON c.id=s.city_id JOIN provinces p ON p.id=c.province_id WHERE s.id=? FOR UPDATE', [$shopId])[0] ?? null;
            if (!$shop || $shop['deleted_at'] !== null || (int) $shop['owner_id'] === $userId) throw new InvalidArgumentException('Cette crèmerie ne peut pas recevoir ta commande.');
            $summary = Cart::summarize($userId, $items,
                function (int $sid, int $pid) use ($shopId, $shop): ?array {
                    if ($sid !== $shopId) return null;
                    $p = $this->rows('SELECT * FROM products WHERE id=? AND shop_id=? AND is_active=1 FOR UPDATE', [$pid, $sid])[0] ?? null;
                    if (!$p) return null;
                    if ($p['category_id'] !== null && !$this->rows('SELECT id FROM product_categories WHERE id=? AND shop_id=? AND is_active=1 FOR UPDATE', [$p['category_id'], $sid])) return null;
                    return $p + ['owner_id' => $shop['owner_id'], 'shop_name' => $shop['name']];
                },
                fn(int $pid) => $this->rows('SELECT id, product_id, type, name, price_delta, is_active FROM product_options WHERE product_id=? AND is_active=1 ORDER BY type,name,id FOR UPDATE', [$pid])
            );
            if (!$summary['valid'] || !hash_equals($fingerprint, Cart::fingerprint($summary))) {
                throw new InvalidArgumentException('Le catalogue ou les prix ont changé. Vérifie ton panier avant de confirmer de nouveau.');
            }
            $hours = $this->rows('SELECT day_of_week, opens_at, closes_at FROM shop_hours WHERE shop_id=? ORDER BY day_of_week,opens_at FOR UPDATE', [$shopId]);
            $pickup = ShopSchedule::validatePickup($requestedPickup, $hours, ShopSchedule::zone($shop['timezone'])?->getName() ?? ShopSchedule::defaultTimezone($shop['province_code']));
            $number = 'CONE-' . strtoupper(bin2hex(random_bytes(10)));
            $stmt = $this->prepare("INSERT INTO orders (user_id, shop_id, order_number, status, payment_status, checkout_token, pickup_at) VALUES (?,?,?,'pending','unpaid',?,?)");
            $stmt->execute([$userId, $shopId, $number, $token, $pickup]);
            $id = (int) $this->lastInsertId();
            $insertItem = $this->prepare('INSERT INTO order_items (order_id, product_id, product_name, quantity, unit_price) VALUES (?,?,?,?,?)');
            $insertOption = $this->prepare('INSERT INTO order_item_options (order_item_id, option_name, option_type, price_delta) VALUES (?,?,?,?)');
            foreach ($summary['lines'] as $line) {
                $insertItem->execute([$id, $line['product_id'], $line['name'], $line['quantity'], $line['base_price']]);
                $itemId = (int) $this->lastInsertId();
                foreach ($line['options'] as $option) {
                    $insertOption->execute([$itemId, $option['name'], $option['type'], $option['price_delta']]);
                }
            }
            $this->commit();
            return $id;
        } catch (Throwable $error) {
            if ($this->inTransaction()) $this->rollBack();
            throw $error;
        }
    }

    public static function nextStatuses(string $status, string $payment): array
    {
        $next = match ($status) {
            'pending' => ['confirmed'],
            'confirmed' => ['preparing'],
            'preparing' => ['ready'],
            'ready' => ['completed'],
            default => [],
        };
        if ($payment === 'unpaid' && in_array($status, ['pending', 'confirmed', 'preparing'], true)) $next[] = 'cancelled';
        return $next;
    }

    public function updateForShop(int $shopId, int $orderId, int $actorId, string $target): void
    {
        $this->beginTransaction();
        try {
            $actor = $this->rows("SELECT id, role FROM users WHERE id=? AND status='active' FOR UPDATE", [$actorId])[0] ?? null;
            $shop = $this->rows('SELECT owner_id FROM shops WHERE id=? FOR UPDATE', [$shopId])[0] ?? null;
            if (!$actor || !$shop || !($actor['role'] === 'admin' || ($actor['role'] === 'owner' && (int) $shop['owner_id'] === $actorId))) {
                throw new InvalidArgumentException('Accès interdit.');
            }
            $order = $this->rows('SELECT status, payment_status FROM orders WHERE id=? AND shop_id=? FOR UPDATE', [$orderId, $shopId])[0] ?? null;
            if (!$order || !in_array($target, self::nextStatuses($order['status'], $order['payment_status']), true)) {
                throw new InvalidArgumentException('Ce changement de statut n’est pas autorisé. Actualise la commande.');
            }
            if ($target === 'completed') {
                // En terminant la commande, le commerçant confirme le règlement reçu sur place.
                $stmt = $this->prepare("UPDATE orders SET status='completed', payment_status='paid', paid_at=COALESCE(paid_at, UTC_TIMESTAMP()) WHERE id=? AND shop_id=?");
                $stmt->execute([$orderId, $shopId]);
            } else {
                $stmt = $this->prepare('UPDATE orders SET status=? WHERE id=? AND shop_id=?');
                $stmt->execute([$target, $orderId, $shopId]);
            }
            $this->commit();
        } catch (Throwable $error) {
            if ($this->inTransaction()) $this->rollBack();
            throw $error;
        }
    }
}
