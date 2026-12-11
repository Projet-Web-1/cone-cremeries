<?php

namespace App\Controllers;

use App\Models\MenuCategory;
use App\Models\Shop;
use App\Providers\Auth;
use App\Providers\Csrf;
use App\Providers\Validator;
use App\Providers\View;
use PDOException;

class MenuCategoryController
{
    private function managedShop(string $id): ?array
    {
        $user = Auth::requireUser(['owner', 'admin']);
        if ($user === null) return null;
        $shopId = Validator::positiveInt($id);
        $shop = $shopId === null ? null : (new Shop())->findManageableById($shopId, (int) $user['id']);
        if ($shop === null || $shop['deleted_at'] !== null) {
            http_response_code(404);
            View::render('error', ['status' => 404]);
            return null;
        }
        return $shop;
    }

    public function index(string $id): void
    {
        $shop = $this->managedShop($id);
        if ($shop !== null) $this->render($shop);
    }

    public function save(string $id, array $data = []): void
    {
        $shop = $this->managedShop($id);
        if ($shop === null) return;
        if (!Csrf::verify($data['csrf_token'] ?? null)) {
            http_response_code(403);
            View::render('error', ['status' => 403]);
            return;
        }
        $shopId = (int) $shop['id'];
        $action = $data['action'] ?? '';
        $categoryId = Validator::positiveInt($data['category_id'] ?? null);
        $name = is_string($data['name'] ?? null) ? trim($data['name']) : '';
        $model = new MenuCategory();
        try {
            if ($action === 'delete' && $categoryId !== null) {
                if (!$model->deleteEmptyForShop($shopId, $categoryId)) throw new \InvalidArgumentException('Cette catégorie est introuvable ou contient encore des produits.');
            } elseif (in_array($action, ['create', 'update'], true)) {
                if ($name === '' || mb_strlen($name) > 100) throw new \InvalidArgumentException('Entre un nom de 1 à 100 caractères.');
                if ($action === 'create') $model->addForShop($shopId, $name);
                elseif ($categoryId === null || !$model->updateForShop($shopId, $categoryId, $name, ($data['is_active'] ?? null) === '1')) throw new \InvalidArgumentException('Catégorie introuvable.');
            } else throw new \InvalidArgumentException('Action invalide.');
        } catch (\InvalidArgumentException $error) {
            http_response_code(422);
            $this->render($shop, $error->getMessage());
            return;
        } catch (PDOException $error) {
            if ((int) ($error->errorInfo[1] ?? 0) !== 1062) throw $error;
            http_response_code(422);
            $this->render($shop, 'Une catégorie de ce nom existe déjà dans cette crèmerie.');
            return;
        }
        View::notify(match ($action) {
            'create' => 'Catégorie ajoutée.',
            'update' => 'Catégorie modifiée.',
            'delete' => 'Catégorie supprimée.',
        });
        View::redirect('mes-cremeries/' . $shopId . '/categories-menu');
    }

    private function render(array $shop, ?string $error = null): void
    {
        View::render('owner-menu-categories', [
            'shop' => $shop,
            'menuCategories' => (new MenuCategory())->forShop((int) $shop['id']),
            'csrfToken' => Csrf::token(),
            'error' => $error,
        ]);
    }
}
