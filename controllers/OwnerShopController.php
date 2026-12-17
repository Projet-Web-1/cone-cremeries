<?php

namespace App\Controllers;

use App\Models\Shop;
use App\Models\User;
use App\Providers\View;
use App\Models\City;
use App\Models\Province;
use App\Providers\Csrf;
use App\Providers\Validator;
use App\Models\Category;

class OwnerShopController
{
    private function requireShopUserId(bool $allowAdmin = false): ?int
    {
        $userId = $_SESSION['user_id'] ?? null;

        if (!is_int($userId) || $userId < 1) {
            View::redirect('se-connecter');
            return null;
        }

        $account = (new User())->findProfileByUserId($userId);

        if ($account === null) {
            unset($_SESSION['user_id']);
            View::redirect('se-connecter');
            return null;
        }

        $allowedRoles = $allowAdmin ? ['owner', 'admin'] : ['owner'];

        if (!in_array($account['role'], $allowedRoles, true)) {
            http_response_code(403);
            View::render('error', ['status' => 403]);
            return null;
        }

        return $userId;
    }
    public function index(): void
    {
        $ownerId = $this->requireShopUserId();

        if ($ownerId === null) {
            return;
        }

        $model = new Shop();
        View::render('owned-shops', [
            'shops' => $model->findActiveByOwnerId($ownerId),
            'archivedShops' => $model->findByOwnerId($ownerId, true),
            'restoreCsrfToken' => Csrf::token(),
        ]);
    }

    public function create(): void
    {
        if ($this->requireShopUserId() === null) {
            return;
        }

        $this->renderShopForm('owner-shop-create');
    }

    private function renderShopForm(string $template, array $extra = []): void
    {
        $citiesByProvince = [];

        foreach ((new City())->select('name') as $city) {
            $citiesByProvince[$city['province_id']][] = $city;
        }

        View::render($template, array_merge([
            'provinces' => (new Province())->select('name'),
            'citiesByProvince' => $citiesByProvince,
            'csrfToken' => Csrf::token(),
            'categories' => (new Category())->select('name'),
            'selectedCategoryIds' => [],
        ], $extra));
    }
    public function store(array $data = []): void
    {
        $ownerId = $this->requireShopUserId();

        if ($ownerId === null) {
            return;
        }

        if (!Csrf::verify($data['csrf_token'] ?? null)) {
            http_response_code(403);
            View::render('error', ['status' => 403]);
            return;
        }

        try {
            $form = $this->validateShopForm($data);
        } catch (\InvalidArgumentException $exception) {
            $this->showCreateError($exception->getMessage());
            return;
        }
        $form['categoryIds'];
        $fields = $form['fields'];
        $imageUrls = $form['imageUrls'];

        try {
            (new Shop())->createOwnedShop(
                $ownerId,
                $fields,
                $imageUrls,
                $form['imageAltTexts'],
                $form['categoryIds']
            );
        } catch (\DomainException) {
            http_response_code(403);
            View::render('error', ['status' => 403]);
            return;
        }

        View::notify('Crèmerie créée.');
        View::redirect('mes-cremeries');
    }

    private function showCreateError(string $message): void
    {
        http_response_code(422);
        $this->renderShopForm('owner-shop-create', ['shopError' => $message]);
    }

    public function edit(string $id): void
    {
        $ownerId = $this->requireShopUserId(true);

        if ($ownerId === null) {
            return;
        }

        $shopId = Validator::positiveInt($id);
        $model = new Shop();
        $shop = $shopId === null ? null : $model->findManageableById($shopId, $ownerId);

        if ($shop === null) {
            http_response_code(404);
            View::render('error', ['status' => 404]);
            return;
        }
        $images = $model->findImages($shopId);
        $this->renderShopForm('owner-shop-edit', [
            'formShop' => $shop,
            'imageUrls' => array_column($images, 'image_url'),
            'imageAltTexts' => array_column($images, 'alt_text'),
            'selectedCategoryIds' => $model->findCategoryIds($shopId),
        ]);
    }

    /**
     * Enregistre les modifications d'une crèmerie du propriétaire connecté.
     */
    public function update(string $id, array $data = []): void
    {
        $ownerId = $this->requireShopUserId(true);

        if ($ownerId === null) {
            return;
        }

        if (!Csrf::verify($data['csrf_token'] ?? null)) {
            http_response_code(403);
            View::render('error', ['status' => 403]);
            return;
        }

        $shopId = Validator::positiveInt($id);
        $model = new Shop();
        $shop = $shopId === null ? null : $model->findManageableById($shopId, $ownerId);

        if ($shop === null) {
            http_response_code(404);
            View::render('error', ['status' => 404]);
            return;
        }

        try {
            $form = $this->validateShopForm($data);
        } catch (\InvalidArgumentException $exception) {
            foreach (['name', 'description', 'address', 'postal_code'] as $field) {
                $value = $data[$field] ?? '';
                $shop[$field] = is_string($value) ? $value : '';
            }

            $shop['province_id'] = Validator::positiveInt($data['province_id'] ?? null);
            $shop['city_id'] = Validator::positiveInt($data['city_id'] ?? null);

            $submittedImages = $data['image_urls'] ?? [];
            $submittedImageUrls = [];

            for ($index = 0; $index < 3; $index++) {
                $value = is_array($submittedImages) ? ($submittedImages[$index] ?? '') : '';
                $submittedImageUrls[] = is_string($value) ? $value : '';
            }

            http_response_code(422);
            $this->renderShopForm('owner-shop-edit', [
                'formShop' => $shop,
                'imageUrls' => array_column($model->findImages($shopId), 'image_url'),
                'submittedImageUrls' => $submittedImageUrls,
                'shopUpdateError' => $exception->getMessage(),
                'submittedImageKinds' => is_array($data['image_kinds'] ?? null)
                    ? array_filter($data['image_kinds'], 'is_string')
                    : [],
                'submittedImageAltTexts' => is_array($data['image_alts'] ?? null)
                    ? array_filter($data['image_alts'], 'is_string')
                    : [],
                'selectedCategoryIds' => is_array($data['category_ids'] ?? null)
                    ? array_map(
                        static fn($value): ?int => Validator::positiveInt($value),
                        $data['category_ids']
                    )
                    : [],
            ]);
            return;
        }

        try {
            $model->updateManagedShop(
                $shopId,
                $ownerId,
                $form['fields'],
                $form['imageUrls'],
                $form['imageAltTexts'],
                $form['categoryIds']
            );
        } catch (\DomainException) {
            http_response_code(404);
            View::render('error', ['status' => 404]);
            return;
        }

        View::notify('Crèmerie modifiée.');
        if (($shop['deleted_at'] ?? null) !== null) {
            View::redirect('mes-cremeries/' . $shopId . '/modifier');
            return;
        }

        View::redirect('shops/' . $shopId);
    }
    /**
     * Archive une crèmerie du propriétaire connecté.
     */
    public function archive(string $id, array $data = []): void
    {
        $ownerId = $this->requireShopUserId(true);

        if ($ownerId === null) {
            return;
        }

        if (!Csrf::verify($data['csrf_token'] ?? null)) {
            http_response_code(403);
            View::render('error', ['status' => 403]);
            return;
        }

        $shopId = Validator::positiveInt($id);

        if ($shopId === null || !(new Shop())->archiveManagedShop($shopId, $ownerId)) {
            http_response_code(404);
            View::render('error', ['status' => 404]);
            return;
        }

        $role = \App\Providers\Auth::user()['role'] ?? null;
        View::notify('Crèmerie archivée.');
        View::redirect($role === 'admin' ? 'admin/cremeries' : 'mes-cremeries');
    }

    public function restore(string $id, array $data = []): void
    {
        $actor = \App\Providers\Auth::requireUser(['owner', 'admin']);
        if ($actor === null) {
            return;
        }
        if (!Csrf::verify($data['csrf_token'] ?? null)) {
            http_response_code(403);
            View::render('error', ['status' => 403]);
            return;
        }
        $shopId = Validator::positiveInt($id);
        if ($shopId === null || !(new Shop())->restoreManagedShop($shopId, (int) $actor['id'])) {
            http_response_code(404);
            View::render('error', ['status' => 404]);
            return;
        }
        View::notify('Crèmerie restaurée.');
        View::redirect($actor['role'] === 'admin' ? 'admin/cremeries' : 'mes-cremeries');
    }

    /**
     * Valide et prépare les données du formulaire de crèmerie.
     *
     * @return array{fields: array, imageUrls: list<string>,imageAltTexts: list<string>}
     * @throws \InvalidArgumentException Si une donnée du formulaire est invalide.
     *
     */
    private function validImageUrl(string $url): bool
    {
        if (filter_var($url, FILTER_VALIDATE_URL) !== false
            && in_array(strtolower((string) parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true)) {
            return true;
        }
        // Les images de démonstration sont des fichiers publics du projet.
        if (!preg_match('~\A/public/assets/images/[a-zA-Z0-9_./ -]+\.(?:webp|jpe?g|png|gif)\z~i', $url)) {
            return false;
        }
        $root = realpath(__DIR__ . '/../public/assets/images');
        $file = realpath(__DIR__ . '/..' . $url);
        return $root !== false && $file !== false && is_file($file)
            && str_starts_with($file, $root . DIRECTORY_SEPARATOR);
    }

    private function validateShopForm(array $data): array
    {
        $fields = [];
        foreach (['name', 'description', 'address', 'postal_code'] as $field) {
            $value = $data[$field] ?? '';
            $fields[$field] = is_string($value) ? trim($value) : '';
        }

        if (
            $fields['name'] === '' || mb_strlen($fields['name']) > 150
            || $fields['address'] === '' || mb_strlen($fields['address']) > 255
            || strlen($fields['description']) > 65_535
        ) {
            throw new \InvalidArgumentException("Vérifie le nom, l'adresse et la description.");
        }

        $provinceId = Validator::positiveInt($data['province_id'] ?? null);
        $cityId = Validator::positiveInt($data['city_id'] ?? null);
        $city = $cityId === null ? false : (new City())->selectId($cityId);

        if ($provinceId === null || !$city || (int) $city['province_id'] !== $provinceId) {
            throw new \InvalidArgumentException('Choisis une ville qui correspond à la province.');
        }

        $postalCode = strtoupper(str_replace(' ', '', $fields['postal_code']));

        if (!preg_match('/\A[ABCEGHJKLMNPRSTVWXYZ][0-9][ABCEGHJKLMNPRSTVWXYZ][0-9][ABCEGHJKLMNPRSTVWXYZ][0-9]\z/', $postalCode)) {
            throw new \InvalidArgumentException('Entre un code postal au format A1A 1A1.');
        }

        $submittedImages = $data['image_urls'] ?? [];

        if (
            !is_array($submittedImages) || count($submittedImages) > 3
            || !is_string($submittedImages[0] ?? null)
            || trim($submittedImages[0]) === ''
        ) {
            throw new \InvalidArgumentException(
                "Ajoute une image principale et jusqu'à deux autres images."
            );
        }
        $imageKinds = $data['image_kinds'] ?? [];
        $submittedAlts = $data['image_alts'] ?? [];

        if (!is_array($imageKinds) || !is_array($submittedAlts)) {
            throw new \InvalidArgumentException('Vérifie les descriptions des images.');
        }

        $imageAltTexts = [];
        $imageUrls = [];

        foreach ($submittedImages as $index => $value) {
            $url = is_string($value) ? trim($value) : null;

            if ($url === '') {
                continue;
            }

            if (
                $url === null || strlen($url) > 2048
                || !$this->validImageUrl($url)
            ) {
                throw new \InvalidArgumentException(
                    'Chaque image doit avoir une URL HTTP(S) valide ou un chemin vers une image du projet.'
                );
            }
            $kind = $imageKinds[$index] ?? null;
            $alt = $submittedAlts[$index] ?? '';

            if ($kind === 'decorative') {
                $imageAltTexts[] = '';
            } elseif ($kind === 'informative') {
                $alt = is_string($alt) ? trim($alt) : '';

                if ($alt === '' || mb_strlen($alt) > 255) {
                    throw new \InvalidArgumentException(
                        'Décris chaque image informative en 255 caractères ou moins.'
                    );
                }

                $imageAltTexts[] = $alt;
            } else {
                throw new \InvalidArgumentException(
                    'Indique si chaque image ajoutée est informative ou décorative.'
                );
            }
            $imageUrls[] = $url;
        }

        $fields['city_id'] = $cityId;
        $fields['postal_code'] = substr($postalCode, 0, 3) . ' ' . substr($postalCode, 3);

        $categoryIds = null;

        if (($data['categories_present'] ?? null) === '1') {
            $submittedCategories = $data['category_ids'] ?? [];

            if (!is_array($submittedCategories)) {
                throw new \InvalidArgumentException('Sélectionne des catégories valides.');
            }

            $availableIds = array_map('intval', array_column((new Category())->select('name'), 'id'));
            $categoryIds = [];

            foreach ($submittedCategories as $value) {
                $categoryId = Validator::positiveInt($value);

                if ($categoryId === null || !in_array($categoryId, $availableIds, true)) {
                    throw new \InvalidArgumentException('Une catégorie sélectionnée est introuvable.');
                }

                $categoryIds[$categoryId] = $categoryId;
            }

            $categoryIds = array_values($categoryIds);
        }

        return [
            'fields' => $fields,
            'imageUrls' => $imageUrls,
            'imageAltTexts' => $imageAltTexts,
            'categoryIds' => $categoryIds,
        ];
    }
}
