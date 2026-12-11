<?php

namespace App\Models;

/** Catégories commerciales d'une seule crèmerie, distinctes des filtres globaux. */
class MenuCategory extends CRUD
{
    public function forShop(int $shopId): array
    {
        $statement = $this->prepare('SELECT id, name, is_active FROM product_categories WHERE shop_id = :shop ORDER BY position, name, id');
        $statement->execute(['shop' => $shopId]);
        return $statement->fetchAll();
    }

    public function addForShop(int $shopId, string $name): void
    {
        $statement = $this->prepare('INSERT INTO product_categories (shop_id, name) VALUES (:shop, :name)');
        $statement->execute(['shop' => $shopId, 'name' => $name]);
    }

    public function updateForShop(int $shopId, int $categoryId, string $name, bool $active): bool
    {
        $statement = $this->prepare('UPDATE product_categories SET name = :name, is_active = :active WHERE id = :id AND shop_id = :shop');
        $statement->execute(['name' => $name, 'active' => (int) $active, 'id' => $categoryId, 'shop' => $shopId]);
        // rowCount() peut être zéro si aucune valeur n'a changé.
        $check = $this->prepare('SELECT 1 FROM product_categories WHERE id = :id AND shop_id = :shop');
        $check->execute(['id' => $categoryId, 'shop' => $shopId]);
        return $check->fetchColumn() !== false;
    }

    public function deleteEmptyForShop(int $shopId, int $categoryId): bool
    {
        // Ne pas supprimer une catégorie contenant des produits, même inactifs.
        $statement = $this->prepare('DELETE FROM product_categories WHERE id = :id AND shop_id = :shop AND NOT EXISTS (SELECT 1 FROM products WHERE products.category_id = product_categories.id)');
        $statement->execute(['id' => $categoryId, 'shop' => $shopId]);
        return $statement->rowCount() === 1;
    }
}
