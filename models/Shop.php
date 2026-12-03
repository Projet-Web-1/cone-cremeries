<?php

namespace App\Models;

use PDO;
use InvalidArgumentException;

class Shop extends CRUD
{
    protected $table = 'shops';
    protected $primaryKey = 'id';
    protected $fillable = [
        'owner_id',
        'city_id',
        'name',
        'description',
        'address',
        'postal_code',
        'phone',
        'website_url',
        'latitude',
        'longitude',
        'timezone',
        'deleted_at'
    ];

    public static function normalizeFilters(array $data = []): array
    {
        $q = $data['q'] ?? '';

        if (!is_string($q) || strlen($q) > 600) {
            throw new InvalidArgumentException('Recherche invalide.');
        }

        $filters = ['q' => trim($q)];

        foreach (['province_id', 'city_id', 'category_id'] as $field) {
            $value = $data[$field] ?? '';

            if ($value === '') {
                $filters[$field] = null;
                continue;
            }

            $id = filter_var(
                $value,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            );

            if ($id === false) {
                throw new InvalidArgumentException(
                    'Filtre invalide : ' . $field
                );
            }

            $filters[$field] = $id;
        }

        $sort = $data['sort'] ?? 'name_asc';

        // Compatibilité avec l'exemple du devis.
        if ($sort === 'name') {
            $sort = 'name_asc';
        }

        if (!in_array($sort, ['name_asc', 'name_desc'], true)) {
            throw new InvalidArgumentException('Tri invalide.');
        }

        $filters['sort'] = $sort;

        return $filters;
    }

    public function search(array $data = []): array
    {
        $filters = self::normalizeFilters($data);

        $sql = "
        SELECT
            s.id,
            s.name,
            s.description,
            s.address,
            s.postal_code,
            c.name AS city,
            p.name AS province,
            p.code AS province_code,
            i.image_url,

            COALESCE(r.review_count, 0)
                AS review_count,

            COALESCE(r.average_rating, 0)
                AS average_rating,

            (
                SELECT JSON_ARRAYAGG(cat.name)
                FROM shop_categories sc
                INNER JOIN categories cat
                    ON cat.id = sc.category_id
                WHERE sc.shop_id = s.id
            ) AS categories

        FROM shops s

        INNER JOIN cities c
            ON c.id = s.city_id

        INNER JOIN provinces p
            ON p.id = c.province_id

        LEFT JOIN shop_images i
            ON i.shop_id = s.id
            AND i.position = 1

        LEFT JOIN (
            SELECT
                shop_id,
                COUNT(*) AS review_count,
                AVG(rating) AS average_rating
            FROM reviews
            GROUP BY shop_id
        ) r ON r.shop_id = s.id

        WHERE s.deleted_at IS NULL
    ";

        $params = [];

        if ($filters['q'] !== '') {

            $sql .= " AND LOCATE(:q, s.name) > 0";

            $params['q'] = $filters['q'];
        }

        if ($filters['province_id'] !== null) {

            $sql .= " AND c.province_id = :province_id";

            $params['province_id'] =
                $filters['province_id'];
        }

        if ($filters['city_id'] !== null) {

            $sql .= " AND s.city_id = :city_id";

            $params['city_id'] = $filters['city_id'];
        }

        if ($filters['category_id'] !== null) {

            $sql .= "
            AND EXISTS (
                SELECT 1
                FROM shop_categories sc
                WHERE sc.shop_id = s.id
                AND sc.category_id = :category_id
            )
        ";

            $params['category_id'] = $filters['category_id'];
        }

        $order = $filters['sort'] === 'name_desc' ? 'DESC' : 'ASC';

        $sql .= " ORDER BY s.name $order, s.id ASC";

        $stmt = $this->prepare($sql);

        foreach ($params as $key => $value) {

            $stmt->bindValue(
                ':' . $key,
                $value,
                is_int($value)
                    ? PDO::PARAM_INT
                    : PDO::PARAM_STR
            );
        }

        $stmt->execute();

        $rows = $stmt->fetchAll();

        $shops = [];

        foreach ($rows as $row) {

            $categories = json_decode(
                $row['categories'] ?? '[]',
                true,
                512,
                JSON_THROW_ON_ERROR
            );

            sort($categories);

            $shops[] = [
                'id' => (int) $row['id'],

                'name' => $row['name'],

                'description' => $row['description'],

                'address' => [
                    'street' => $row['address'],
                    'city' => $row['city'],
                    'province' => $row['province'],
                    'province_code' =>
                    $row['province_code'],
                    'postal_code' =>
                    $row['postal_code']
                ],

                'average_rating' => (float) $row['average_rating'],

                'review_count' => (int) $row['review_count'],

                'categories' => $categories,

                'image' => $row['image_url'] !== null
                    ? [
                        'url' => $row['image_url'],
                        'caption' => $row['name']
                    ]
                    : null
            ];
        }

        return $shops;
    }
}
