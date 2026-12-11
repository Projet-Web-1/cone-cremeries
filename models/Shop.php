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
     * Récupère les crèmeries actives pour les cartes de l'accueil.
     *
     * Chaque ligne contient les coordonnées, l'image principale et les
     * statistiques d'avis. La note moyenne vaut null sans avis.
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
     * @param array<string, mixed> $data Filtres reçus du formulaire ou de l'API.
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
    public function search(array $data = [], ?array $user = null): array
    {
        $filters = self::normalizeFilters($data);

        $sql = '
            SELECT
                shop.id,
                shop.owner_id,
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
        $favoriteIds = $user === null ? [] : (new Favorite())->idsForUser((int) $user['id']);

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
                'is_owned' => $user !== null && $user['role'] === 'owner' && (int) $user['id'] === (int) $row['owner_id'],
                'can_favorite' => $user !== null && \App\Providers\Auth::canInteractWithShop($user, (int) $row['owner_id']),
                'is_favorite' => in_array((int) $row['id'], $favoriteIds, true),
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
     * Récupère une crèmerie active pour l'en-tête de son menu.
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
            shop.owner_id,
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
        SELECT image_url, alt_text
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
          AND (category_id IS NULL OR EXISTS (SELECT 1 FROM product_categories pc WHERE pc.id = products.category_id AND pc.shop_id = products.shop_id AND pc.is_active = 1))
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
    /**
     * Liste les crèmeries actives d'un propriétaire avec leur photo principale.
     *
     * @param int $ownerId Identifiant du propriétaire.
     * @return list<array{id: int|string, name: string, city: string, image_url: string|null}>
     */
    public function findActiveByOwnerId(int $ownerId): array
    {
        $sql = "
        SELECT
            shop.id,
            shop.name,
            city.name AS city,
            image.image_url
        FROM shops AS shop
        JOIN cities AS city ON city.id = shop.city_id
        LEFT JOIN shop_images AS image
            ON image.shop_id = shop.id AND image.position = 1
        WHERE shop.owner_id = :owner_id
          AND shop.deleted_at IS NULL
        ORDER BY shop.name, shop.id
    ";

        $statement = $this->prepare($sql);
        $statement->bindValue(':owner_id', $ownerId, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Crée une crèmerie pour un propriétaire actif et enregistre ses images.
     *
     * @param int $ownerId Identifiant du propriétaire connecté.
     * @param array{city_id: int, name: string, description: string, address: string, postal_code: string} $data
     * @param list<string> $imageUrls URL validées.
     * @return int Identifiant de la crèmerie créée.
     * @throws \DomainException Si le compte n'est plus un propriétaire actif.
     * @throws \PDOException Si une écriture échoue.
     */
    public function createOwnedShop(int $ownerId, array $data, array $imageUrls, array $imageAltTexts, ?array $categoryIds = null): int
    {
        $this->beginTransaction();

        try {
            $shop = $this->prepare(
                "INSERT INTO shops (owner_id, city_id, name, description, address, postal_code)
             SELECT id, :city_id, :name, :description, :address, :postal_code
             FROM users
             WHERE id = :owner_id AND role = 'owner' AND status = 'active'"
            );

            $shop->execute([
                'owner_id' => $ownerId,
                'city_id' => $data['city_id'],
                'name' => $data['name'],
                'description' => $data['description'],
                'address' => $data['address'],
                'postal_code' => $data['postal_code'],
            ]);

            if ($shop->rowCount() !== 1) {
                throw new \DomainException('Le compte doit être un propriétaire actif.');
            }

            $shopId = (int) $this->lastInsertId();
            $image = $this->prepare(
                'INSERT INTO shop_images (shop_id, image_url, alt_text, position)
                VALUES (:shop_id, :image_url, :alt_text, :position)'
            );

            foreach ($imageUrls as $index => $url) {
                $image->execute([
                    'shop_id' => $shopId,
                    'image_url' => $url,
                    'position' => $index + 1,
                    'alt_text' => $imageAltTexts[$index],
                ]);
            }
            if ($categoryIds !== null) {
                $this->replaceCategories($shopId, $categoryIds);
            }
            $this->commit();

            return $shopId;
        } catch (\Throwable $exception) {
            if ($this->inTransaction()) {
                $this->rollBack();
            }

            throw $exception;
        }
    }
    public function findManageableById(int $shopId, int $actorId): ?array
    {
        $statement = $this->prepare(
            "SELECT shop.id, shop.name, shop.description, shop.address,
                shop.postal_code, shop.city_id, shop.deleted_at,
                city.province_id, city.name AS city
         FROM shops AS shop
         JOIN cities AS city ON city.id = shop.city_id
         JOIN users AS actor ON actor.id = :actor_id
         WHERE shop.id = :shop_id
           AND actor.status = 'active'
           AND (
               actor.role = 'admin'
               OR (
                   actor.role = 'owner'
                   AND shop.owner_id = actor.id
                   AND shop.deleted_at IS NULL
               )
           )"
        );

        $statement->execute([
            'shop_id' => $shopId,
            'actor_id' => $actorId,
        ]);

        $shop = $statement->fetch(PDO::FETCH_ASSOC);

        return $shop === false ? null : $shop;
    }
    /**
     * Enregistre les renseignements et les images d'une crèmerie.
     *
     * @param array $data Champs validés de la crèmerie.
     * @param list<string> $imageUrls URL validées, en commençant par l'image principale.
     * @param list<string> $imageAltTexts Textes alternatifs dans le même ordre que les URL.
     * @throws \DomainException Si le compte connecté ne peut pas modifier la crèmerie.
     */
    public function updateManagedShop(
        int $shopId,
        int $actorId,
        array $data,
        array $imageUrls,
        array $imageAltTexts,
        ?array $categoryIds = null
    ): void {
        $this->beginTransaction();

        try {
            $managedShop = $this->prepare(
                "SELECT shop.id
             FROM shops AS shop
             JOIN users AS actor ON actor.id = :actor_id
             WHERE shop.id = :shop_id
               AND actor.status = 'active'
               AND (
                   actor.role = 'admin'
                   OR (
                       actor.role = 'owner'
                       AND shop.owner_id = actor.id
                       AND shop.deleted_at IS NULL
                   )
               )
             FOR UPDATE"
            );

            $managedShop->execute([
                'shop_id' => $shopId,
                'actor_id' => $actorId,
            ]);

            if ($managedShop->fetchColumn() === false) {
                throw new \DomainException('Cette crèmerie ne peut pas être modifiée.');
            }

            $shop = $this->prepare(
                'UPDATE shops
             SET city_id = :city_id,
                 name = :name,
                 description = :description,
                 address = :address,
                 postal_code = :postal_code
             WHERE id = :shop_id'
            );

            $shop->execute([
                'shop_id' => $shopId,
                'city_id' => $data['city_id'],
                'name' => $data['name'],
                'description' => $data['description'],
                'address' => $data['address'],
                'postal_code' => $data['postal_code'],
            ]);

            $images = $this->prepare(
                'SELECT position
             FROM shop_images
             WHERE shop_id = :shop_id'
            );
            $images->execute(['shop_id' => $shopId]);
            $existingPositions = array_map('intval', $images->fetchAll(PDO::FETCH_COLUMN));

            $updateImage = $this->prepare(
                'UPDATE shop_images
             SET image_url = :image_url, alt_text = :alt_text
             WHERE shop_id = :shop_id AND position = :position'
            );

            $insertImage = $this->prepare(
                'INSERT INTO shop_images (shop_id, image_url, alt_text, position)
             VALUES (:shop_id, :image_url, :alt_text, :position)'
            );

            foreach ($imageUrls as $index => $url) {
                $position = $index + 1;
                $statement = in_array($position, $existingPositions, true)
                    ? $updateImage
                    : $insertImage;

                $statement->execute([
                    'shop_id' => $shopId,
                    'image_url' => $url,
                    'alt_text' => $imageAltTexts[$index],
                    'position' => $position,
                ]);
            }

            $removeImages = $this->prepare(
                'DELETE FROM shop_images
             WHERE shop_id = :shop_id AND position > :last_position'
            );

            $removeImages->execute([
                'shop_id' => $shopId,
                'last_position' => count($imageUrls),
            ]);
            if ($categoryIds !== null) {
                $this->replaceCategories($shopId, $categoryIds);
            }
            $this->commit();
        } catch (\Throwable $exception) {
            if ($this->inTransaction()) {
                $this->rollBack();
            }

            throw $exception;
        }
    }
    /**
     * Archive une crèmerie active appartenant au propriétaire indiqué.
     *
     * @return bool Vrai si la crèmerie a été archivée.
     */
    public function archiveManagedShop(int $shopId, int $actorId): bool
    {
        $statement = $this->prepare(
            "UPDATE shops AS shop
         JOIN users AS actor ON actor.id = :actor_id
         SET shop.deleted_at = CURRENT_TIMESTAMP
         WHERE shop.id = :shop_id
           AND shop.deleted_at IS NULL
           AND actor.status = 'active'
           AND (
               actor.role = 'admin'
               OR (actor.role = 'owner' AND shop.owner_id = actor.id)
           )"
        );

        $statement->execute([
            'shop_id' => $shopId,
            'actor_id' => $actorId,
        ]);

        return $statement->rowCount() === 1;
    }
    public function listForAdmin(): array
    {
        $statement = $this->query(
            'SELECT shop.id, shop.name, shop.deleted_at,
                city.name AS city,
                owner.first_name AS owner_first_name,
                owner.last_name AS owner_last_name
         FROM shops AS shop
         LEFT JOIN cities AS city ON city.id = shop.city_id
         LEFT JOIN users AS owner ON owner.id = shop.owner_id
         ORDER BY shop.deleted_at IS NOT NULL, shop.name, shop.id'
        );

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }
    public function findCategoryIds(int $shopId): array
    {
        $statement = $this->prepare(
            'SELECT category_id FROM shop_categories WHERE shop_id = :shop_id'
        );
        $statement->execute(['shop_id' => $shopId]);

        return array_map('intval', $statement->fetchAll(PDO::FETCH_COLUMN));
    }

    private function replaceCategories(int $shopId, array $categoryIds): void
    {
        $remove = $this->prepare(
            'DELETE FROM shop_categories WHERE shop_id = :shop_id'
        );
        $remove->execute(['shop_id' => $shopId]);

        $insert = $this->prepare(
            'INSERT INTO shop_categories (shop_id, category_id)
         VALUES (:shop_id, :category_id)'
        );

        foreach ($categoryIds as $categoryId) {
            $insert->execute([
                'shop_id' => $shopId,
                'category_id' => $categoryId,
            ]);
        }
    }
}
