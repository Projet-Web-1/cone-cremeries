<?php

namespace App\Models;

/** Consultation de l'historique : chaque requête est limitée au client connecté. */
class Order extends CRUD
{
    protected string $table = 'orders';

    private const SUMMARY = "SELECT o.id, o.order_number, o.status, o.payment_status,
        o.created_at, o.pickup_at, s.name AS shop_name,
        COALESCE((SELECT SUM(oi.quantity * (oi.unit_price + COALESCE(opt.extra, 0)))
            FROM order_items oi
            LEFT JOIN (SELECT order_item_id, SUM(price_delta) AS extra
                       FROM order_item_options GROUP BY order_item_id) opt
                ON opt.order_item_id = oi.id
            WHERE oi.order_id = o.id), 0) AS total_amount
        FROM orders o JOIN shops s ON s.id = o.shop_id";

    public function forCustomer(int $userId): array
    {
        $stmt = $this->prepare(self::SUMMARY . ' WHERE o.user_id = :uid ORDER BY o.created_at DESC, o.id DESC');
        $stmt->execute(['uid' => $userId]);
        return $stmt->fetchAll();
    }

    public function detailForCustomer(int $id, int $userId): ?array
    {
        // L'identifiant seul ne suffit jamais pour autoriser l'accès.
        $stmt = $this->prepare(self::SUMMARY . ' WHERE o.id = :id AND o.user_id = :uid');
        $stmt->execute(['id' => $id, 'uid' => $userId]);
        $order = $stmt->fetch();
        if ($order === false) {
            return null;
        }

        $stmt = $this->prepare("SELECT oi.id, oi.product_name, oi.quantity, oi.unit_price,
            COALESCE(opt.extra, 0) AS option_total,
            oi.quantity * (oi.unit_price + COALESCE(opt.extra, 0)) AS subtotal
            FROM order_items oi JOIN orders o ON o.id = oi.order_id
            LEFT JOIN (SELECT order_item_id, SUM(price_delta) AS extra
                       FROM order_item_options GROUP BY order_item_id) opt ON opt.order_item_id = oi.id
            WHERE o.id = :id AND o.user_id = :uid ORDER BY oi.id");
        $stmt->execute(['id' => $id, 'uid' => $userId]);
        $items = $stmt->fetchAll();

        $stmt = $this->prepare('SELECT x.order_item_id, x.option_name, x.option_type, x.price_delta
            FROM order_item_options x JOIN order_items oi ON oi.id = x.order_item_id
            JOIN orders o ON o.id = oi.order_id
            WHERE o.id = :id AND o.user_id = :uid ORDER BY x.id');
        $stmt->execute(['id' => $id, 'uid' => $userId]);
        $options = [];
        foreach ($stmt->fetchAll() as $option) {
            $options[$option['order_item_id']][] = $option;
        }
        foreach ($items as &$item) {
            $item['options'] = $options[$item['id']] ?? [];
        }
        unset($item);
        $order['items'] = $items;
        return $order;
    }
}
