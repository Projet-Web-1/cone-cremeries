<?php

namespace App\Models;

class Favorite extends CRUD
{
    public function idsForUser(int $userId): array
    {
        $statement = $this->prepare('SELECT shop_id FROM favorites WHERE user_id = :id');
        $statement->execute(['id' => $userId]);
        return array_map('intval', $statement->fetchAll(\PDO::FETCH_COLUMN));
    }

    public function existsForUser(int $userId, int $shopId): bool
    {
        $statement = $this->prepare(
            'SELECT 1
             FROM favorites
             WHERE user_id = :user_id AND shop_id = :shop_id'
        );

        $statement->execute([
            'user_id' => $userId,
            'shop_id' => $shopId,
        ]);

        return $statement->fetchColumn() !== false;
    }

    public function addForUser(int $userId, int $shopId): void
    {
        $statement = $this->prepare(
            'INSERT INTO favorites (user_id, shop_id)
             SELECT :user_id, shop.id
             FROM shops AS shop
             WHERE shop.id = :shop_id AND shop.deleted_at IS NULL
             ON DUPLICATE KEY UPDATE created_at = favorites.created_at'
        );

        $statement->execute([
            'user_id' => $userId,
            'shop_id' => $shopId,
        ]);
    }

    public function removeForUser(int $userId, int $shopId): void
    {
        $statement = $this->prepare(
            'DELETE FROM favorites
             WHERE user_id = :user_id AND shop_id = :shop_id'
        );

        $statement->execute([
            'user_id' => $userId,
            'shop_id' => $shopId,
        ]);
    }
    public function findActiveShopsForUser(int $userId): array
    {
        $statement = $this->prepare(
            'SELECT shop.id, shop.name, shop.description, shop.address,
                shop.postal_code AS zip, city.name AS city,
                province.code AS province_code,
                COALESCE(reviews.review_count, 0) AS review_count,
                reviews.average_rating,
                (
                    SELECT image.image_url
                    FROM shop_images AS image
                    WHERE image.shop_id = shop.id
                    ORDER BY image.position, image.id
                    LIMIT 1
                ) AS image_url
         FROM favorites AS favorite
         JOIN shops AS shop ON shop.id = favorite.shop_id
         JOIN cities AS city ON city.id = shop.city_id
         JOIN provinces AS province ON province.id = city.province_id
         LEFT JOIN (
             SELECT shop_id, COUNT(*) AS review_count, AVG(rating) AS average_rating
             FROM reviews
             GROUP BY shop_id
         ) AS reviews ON reviews.shop_id = shop.id
         WHERE favorite.user_id = :user_id AND shop.deleted_at IS NULL
         ORDER BY favorite.created_at DESC, shop.id DESC'
        );

        $statement->execute(['user_id' => $userId]);

        return $statement->fetchAll(\PDO::FETCH_ASSOC);
    }
}
