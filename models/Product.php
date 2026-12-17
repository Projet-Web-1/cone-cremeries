<?php

namespace App\Models;

use InvalidArgumentException;
use Throwable;

class Product extends CRUD
{
    protected string $table = 'products';

    private function rows(string $sql, array $params): array
    {
        $stmt = $this->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function forShop(int $shopId): array
    {
        return $this->rows('SELECT p.*, c.name AS category_name FROM products p LEFT JOIN product_categories c ON c.id=p.category_id AND c.shop_id=p.shop_id WHERE p.shop_id=? ORDER BY p.is_active DESC,p.name,p.id', [$shopId]);
    }

    public function forManagement(int $shopId, int $productId): ?array
    {
        return $this->rows('SELECT * FROM products WHERE shop_id=? AND id=?', [$shopId, $productId])[0] ?? null;
    }

    public function options(int $productId, bool $activeOnly = false): array
    {
        return $this->rows('SELECT id, product_id, type, name, price_delta, is_active FROM product_options WHERE product_id=?' . ($activeOnly ? ' AND is_active=1' : '') . ' ORDER BY type,name,id', [$productId]);
    }

    public function available(int $shopId, int $productId): ?array
    {
        return $this->rows('SELECT p.*, s.name AS shop_name, s.owner_id FROM products p JOIN shops s ON s.id=p.shop_id WHERE p.shop_id=? AND p.id=? AND p.is_active=1 AND s.deleted_at IS NULL AND (p.category_id IS NULL OR EXISTS (SELECT 1 FROM product_categories c WHERE c.id=p.category_id AND c.shop_id=p.shop_id AND c.is_active=1))', [$shopId, $productId])[0] ?? null;
    }

    /** Vérifier de nouveau les droits et verrouiller la crèmerie pendant une écriture. */
    private function managedWrite(int $shopId, int $actorId, callable $write): mixed
    {
        $this->beginTransaction();
        try {
            $shop = $this->rows("SELECT s.id FROM shops s JOIN users u ON u.id=? WHERE s.id=? AND s.deleted_at IS NULL AND u.status='active' AND (u.role='admin' OR (u.role='owner' AND s.owner_id=u.id)) FOR UPDATE", [$actorId, $shopId]);
            if (!$shop) throw new InvalidArgumentException('Crèmerie introuvable ou accès interdit.');
            $result = $write();
            $this->commit();
            return $result;
        } catch (Throwable $error) {
            if ($this->inTransaction()) $this->rollBack();
            throw $error;
        }
    }

    public function saveForShop(int $shopId, int $actorId, ?int $productId, array $data): int
    {
        return $this->managedWrite($shopId, $actorId, function () use ($shopId, $productId, $data) {
            if ($data['category_id'] !== null && !$this->rows('SELECT id FROM product_categories WHERE id=? AND shop_id=? FOR UPDATE', [$data['category_id'], $shopId])) throw new InvalidArgumentException('La catégorie doit appartenir à cette crèmerie.');
            $values = [$data['category_id'], $data['name'], $data['price'], $data['description'], $data['image_url'], $data['is_active']];
            if ($productId === null) {
                $stmt = $this->prepare('INSERT INTO products (category_id,name,price,description,image_url,is_active,shop_id) VALUES (?,?,?,?,?,?,?)');
                $stmt->execute([...$values, $shopId]);
                return (int) $this->lastInsertId();
            }
            if (!$this->forManagement($shopId, $productId)) throw new InvalidArgumentException('Produit introuvable.');
            $stmt = $this->prepare('UPDATE products SET category_id=?,name=?,price=?,description=?,image_url=?,is_active=? WHERE shop_id=? AND id=?');
            $stmt->execute([...$values, $shopId, $productId]);
            return $productId;
        });
    }

    public function saveOption(int $shopId, int $actorId, int $productId, ?int $optionId, array $data): void
    {
        $this->managedWrite($shopId, $actorId, function () use ($shopId, $productId, $optionId, $data) {
            if (!$this->forManagement($shopId, $productId)) throw new InvalidArgumentException('Produit introuvable.');
            $values = [$data['type'], $data['name'], $data['price_delta'], $data['is_active']];
            if ($optionId === null) {
                $stmt = $this->prepare('INSERT INTO product_options (type,name,price_delta,is_active,product_id) VALUES (?,?,?,?,?)');
                $stmt->execute([...$values, $productId]);
            } else {
                if (!$this->rows('SELECT id FROM product_options WHERE id=? AND product_id=?', [$optionId, $productId])) throw new InvalidArgumentException('Option introuvable.');
                $stmt = $this->prepare('UPDATE product_options SET type=?,name=?,price_delta=?,is_active=? WHERE product_id=? AND id=?');
                $stmt->execute([...$values, $productId, $optionId]);
            }
        });
    }
}
