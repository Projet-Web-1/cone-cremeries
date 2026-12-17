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
        float $rating,
        string $comment
    ): bool {
        $statement = $this->prepare(
            'INSERT INTO reviews (user_id, shop_id, rating, comment)
             SELECT :user_id, shop.id, :rating, :comment
             FROM shops AS shop
             JOIN users AS author ON author.id = :author_id AND author.status = \'active\'
             WHERE shop.id = :shop_id AND shop.deleted_at IS NULL
               AND shop.owner_id <> author.id'
        );

        $statement->execute([
            'user_id' => $userId,
            'author_id' => $userId,
            'shop_id' => $shopId,
            'rating' => $rating,
            'comment' => $comment,
        ]);

        return $statement->rowCount() === 1;
    }
    public function findForUser(int $userId, int $shopId): ?array
    {
        $statement = $this->prepare(
            'SELECT rating, comment FROM reviews WHERE user_id = :user_id AND shop_id = :shop_id'
        );
        $statement->execute(['user_id' => $userId, 'shop_id' => $shopId]);
        $review = $statement->fetch(\PDO::FETCH_ASSOC);

        return $review === false ? null : $review;
    }

    public function updateForUser(int $userId, int $shopId, float $rating, string $comment): bool
    {
        $params = ['user_id' => $userId, 'shop_id' => $shopId, 'rating' => $rating, 'comment' => $comment];
        $scope = " FROM reviews AS review
            JOIN shops AS shop ON shop.id = review.shop_id
            JOIN users AS author ON author.id = review.user_id
            WHERE review.user_id = :user_id AND review.shop_id = :shop_id
              AND shop.deleted_at IS NULL AND author.status = 'active'
              AND shop.owner_id <> author.id";
        $statement = $this->prepare(
            "UPDATE reviews AS review
             JOIN shops AS shop ON shop.id = review.shop_id
             JOIN users AS author ON author.id = review.user_id
             SET review.rating = :rating, review.comment = :comment
             WHERE review.user_id = :user_id AND review.shop_id = :shop_id
               AND shop.deleted_at IS NULL AND author.status = 'active'
               AND shop.owner_id <> author.id"
        );
        $statement->execute($params);
        if ($statement->rowCount() === 1) {
            return true;
        }
        // Une modification identique n'est pas une erreur.
        $statement = $this->prepare('SELECT 1' . $scope . ' AND review.rating = :rating AND BINARY review.comment = BINARY :comment');
        $statement->execute($params);
        return $statement->fetchColumn() !== false;
    }

    public function deleteForUser(int $userId, int $shopId): bool
    {
        $statement = $this->prepare(
            "DELETE review FROM reviews AS review
             JOIN shops AS shop ON shop.id = review.shop_id
             JOIN users AS author ON author.id = review.user_id
             WHERE review.user_id = :user_id AND review.shop_id = :shop_id
               AND shop.deleted_at IS NULL AND author.status = 'active'"
        );
        $statement->execute(['user_id' => $userId, 'shop_id' => $shopId]);
        return $statement->rowCount() === 1;
    }
}
