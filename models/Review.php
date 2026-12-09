<?php

namespace App\Models;

class Review extends CRUD
{
    public function existsForUser(int $userId, int $shopId): bool
    {
        $statement = $this->prepare(
            'SELECT 1
             FROM reviews
             WHERE user_id = :user_id AND shop_id = :shop_id'
        );

        $statement->execute([
            'user_id' => $userId,
            'shop_id' => $shopId,
        ]);

        return $statement->fetchColumn() !== false;
    }

    public function publishForUser(
        int $userId,
        int $shopId,
        int $rating,
        string $comment
    ): bool {
        $statement = $this->prepare(
            'INSERT INTO reviews (user_id, shop_id, rating, comment)
             SELECT :user_id, shop.id, :rating, :comment
             FROM shops AS shop
             WHERE shop.id = :shop_id AND shop.deleted_at IS NULL'
        );

        $statement->execute([
            'user_id' => $userId,
            'shop_id' => $shopId,
            'rating' => $rating,
            'comment' => $comment,
        ]);

        return $statement->rowCount() === 1;
    }
}
