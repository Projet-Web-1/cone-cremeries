<?php

namespace App\Models;

use PDO;

class Shop extends CRUD
{
    protected string $table = 'shops';

    /**
     * Récupère les crèmeries actives pour les cartes de l’accueil.
     *
     * Chaque ligne contient les coordonnées, l’image principale et les
     * statistiques d’avis. La note moyenne vaut null sans avis.
     *
     * @return list<array<string, mixed>> Une ligne par crèmerie, triée par nom.
     */
    public function findActive(): array
    {
        $sql = '
            SELECT
                shop.id,
                shop.name,
                shop.description,
                shop.address,
                shop.postal_code AS zip,
                city.name AS city,
                province.code AS province_code,
                image.image_url,
                COALESCE(review_stats.review_count, 0) AS review_count,
                review_stats.average_rating
            FROM shops AS shop
            JOIN cities AS city ON city.id = shop.city_id
            JOIN provinces AS province ON province.id = city.province_id
                LEFT JOIN shop_images AS image
                    ON image.shop_id = shop.id AND image.position = 1
                LEFT JOIN (
                    SELECT
                        shop_id,
                        COUNT(*) AS review_count,
                        ROUND(AVG(rating), 1) AS average_rating
                    FROM reviews
                    GROUP BY shop_id
                ) AS review_stats ON review_stats.shop_id = shop.id
                WHERE shop.deleted_at IS NULL
                ORDER BY shop.name, shop.id
        ';

        $result = $this->query($sql);

        return $result->fetchAll();
    }
}
