<?php

namespace App\Models;

use InvalidArgumentException;
use App\Providers\Validator;
use PDO;

class Shop extends CRUD
{
    protected string $table = 'shops';

    protected array $fillable = [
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
        'deleted_at',
    ];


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

    /**
     * Valide les filtres reçus et prépare leurs valeurs pour la recherche.
     *
     * @param array<string, mixed> $data Filtres reçus du formulaire ou de l’API.
     * @return array{q: string, province_id: int|null, city_id: int|null, category_id: int|null, sort: string}
     * @throws InvalidArgumentException Si le texte, un identifiant ou le tri est invalide.
     */
    public static function normalizeFilters(array $data = []): array
    {
        $query = $data['q'] ?? '';

        if (!is_string($query) || strlen($query) > 600) {
            throw new InvalidArgumentException('Recherche invalide.');
        }

        $filters = ['q' => trim($query)];

        foreach (['province_id', 'city_id', 'category_id'] as $field) {
            $value = $data[$field] ?? '';

            if ($value === '') {
                $filters[$field] = null;
                continue;
            }

            $id = Validator::positiveInt($value);

            if ($id === null) {
                throw new InvalidArgumentException('Filtre invalide : ' . $field);
            }

            $filters[$field] = $id;
        }

        $sort = $data['sort'] ?? 'name_asc';

        if ($sort === 'name') {
            $sort = 'name_asc';
        }

        if (!in_array($sort, ['name_asc', 'name_desc'], true)) {
            throw new InvalidArgumentException('Tri invalide.');
        }

        $filters['sort'] = $sort;

        return $filters;
    }

    /**
     * Recherche les crèmeries actives selon les filtres et le tri demandés.
     *
     * @param array<string, mixed> $data Filtres facultatifs de recherche.
     * @return list<array<string, mixed>> Les crèmeries correspondant aux filtres.
     * @throws InvalidArgumentException Si un filtre ou le tri est invalide.
     */
    public function search(array $data = []): array
    {
        $filters = self::normalizeFilters($data);

        $sql = '
            SELECT
                shop.id,
                shop.name,
                shop.description,
                shop.address,
                shop.postal_code,
                city.name AS city,
                province.name AS province,
                province.code AS province_code,
                image.image_url,
                COALESCE(review_stats.review_count, 0) AS review_count,
                COALESCE(review_stats.average_rating, 0) AS average_rating,
                (
                    SELECT JSON_ARRAYAGG(category.name)
                    FROM shop_categories AS shop_category
                    JOIN categories AS category
                        ON category.id = shop_category.category_id
                    WHERE shop_category.shop_id = shop.id
                ) AS categories
            FROM shops AS shop
            JOIN cities AS city ON city.id = shop.city_id
            JOIN provinces AS province ON province.id = city.province_id
            LEFT JOIN shop_images AS image
                ON image.shop_id = shop.id AND image.position = 1
            LEFT JOIN (
                SELECT
                    shop_id,
                    COUNT(*) AS review_count,
                    AVG(rating) AS average_rating
                FROM reviews
                GROUP BY shop_id
            ) AS review_stats ON review_stats.shop_id = shop.id
            WHERE shop.deleted_at IS NULL
        ';

        $params = [];

        if ($filters['q'] !== '') {
            $sql .= ' AND LOCATE(:q, shop.name) > 0';
            $params['q'] = $filters['q'];
        }

        if ($filters['province_id'] !== null) {
            $sql .= ' AND city.province_id = :province_id';
            $params['province_id'] = $filters['province_id'];
        }

        if ($filters['city_id'] !== null) {
            $sql .= ' AND shop.city_id = :city_id';
            $params['city_id'] = $filters['city_id'];
        }

        if ($filters['category_id'] !== null) {
            $sql .= '
                AND EXISTS (
                    SELECT 1
                    FROM shop_categories AS shop_category
                    WHERE shop_category.shop_id = shop.id
                        AND shop_category.category_id = :category_id
                )
            ';
            $params['category_id'] = $filters['category_id'];
        }

        $order = $filters['sort'] === 'name_desc' ? 'DESC' : 'ASC';
        $sql .= " ORDER BY shop.name $order, shop.id ASC";

        $statement = $this->prepare($sql);

        foreach ($params as $name => $value) {
            $type = is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR;
            $statement->bindValue(':' . $name, $value, $type);
        }

        $statement->execute();

        $shops = [];

        foreach ($statement->fetchAll() as $row) {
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
                    'province_code' => $row['province_code'],
                    'postal_code' => $row['postal_code'],
                ],
                'average_rating' => (float) $row['average_rating'],
                'review_count' => (int) $row['review_count'],
                'categories' => $categories,
                'image' => $row['image_url'] !== null
                    ? [
                        'url' => $row['image_url'],
                        'caption' => $row['name'],
                    ]
                    : null,
            ];
        }

        return $shops;
    }

    /**
     * Récupère une crèmerie active pour l’en-tête de son menu.
     *
     * @param int $id Identifiant de la crèmerie.
     * @return array{id: int|string, name: string, city: string, image_url: string|null}|null
     * Les données de la crèmerie, ou null si elle est introuvable ou inactive.
     */
    public function findActiveById(int $id): ?array
    {
        $sql = '
        SELECT
            shop.id,
            shop.name,
            shop.description,
            city.name AS city,
            image.image_url
        FROM shops AS shop
        JOIN cities AS city ON city.id = shop.city_id
        LEFT JOIN shop_images AS image
            ON image.shop_id = shop.id AND image.position = 1
        WHERE shop.id = :id AND shop.deleted_at IS NULL
    ';

        $statement = $this->prepare($sql);
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();

        $shop = $statement->fetch();

        return $shop === false ? null : $shop;
    }
    public function findImages(int $shopId): array
    {
        $statement = $this->prepare('
        SELECT image_url
        FROM shop_images
        WHERE shop_id = :shop_id
        ORDER BY position
    ');

        $statement->bindValue(':shop_id', $shopId, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll();
    }
    public function findReviews(int $shopId): array
    {
        $statement = $this->prepare('
        SELECT
            author.first_name AS author_name,
            review.rating,
            review.comment
        FROM reviews AS review
        JOIN users AS author ON author.id = review.user_id
        WHERE review.shop_id = :shop_id
        ORDER BY review.created_at DESC, review.id DESC
    ');

        $statement->bindValue(':shop_id', $shopId, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll();
    }

    public function findMenuCategories(int $shopId): array
    {
        $statement = $this->prepare('
        SELECT id, name
        FROM product_categories
        WHERE shop_id = :shop_id AND is_active = 1
        ORDER BY position, name, id
    ');

        $statement->bindValue(':shop_id', $shopId, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll();
    }

    public function findMenuProducts(int $shopId, ?int $categoryId = null): array
    {
        $sql = '
        SELECT id, name, price, description, image_url
        FROM products
        WHERE shop_id = :shop_id AND is_active = 1
    ';

        if ($categoryId !== null) {
            $sql .= ' AND category_id = :category_id';
        }

        $statement = $this->prepare($sql . ' ORDER BY name, id');
        $statement->bindValue(':shop_id', $shopId, PDO::PARAM_INT);

        if ($categoryId !== null) {
            $statement->bindValue(':category_id', $categoryId, PDO::PARAM_INT);
        }

        $statement->execute();

        return $statement->fetchAll();
    }
}
