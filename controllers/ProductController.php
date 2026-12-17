<?php

namespace App\Controllers;

use App\Models\MenuCategory;
use App\Models\Product;
use App\Models\Shop;
use App\Providers\Auth;
use App\Providers\CatalogRules;
use App\Providers\Csrf;
use App\Providers\Validator;
use App\Providers\View;
use InvalidArgumentException;
use PDOException;

class ProductController
{
    private function context(string $id): ?array
    {
        $user = Auth::requireUser(['owner', 'admin']);
        if ($user === null) return null;
        $shopId = Validator::positiveInt($id);
        $shop = $shopId === null ? null : (new Shop())->findManageableById($shopId, $user['id']);
        if (!$shop || $shop['deleted_at'] !== null) {
            http_response_code(404);
            View::render('error', ['status' => 404]);
            return null;
        }
        return [$shop, $user];
    }

    private function render(array $shop, ?int $productId = null, ?string $error = null): void
    {
        $model = new Product();
        $product = $productId === null ? null : $model->forManagement((int) $shop['id'], $productId);
        if ($productId !== null && !$product) {
            http_response_code(404);
            View::render('error', ['status' => 404]);
            return;
        }
        View::render('owner-products', [
            'shop' => $shop, 'products' => $model->forShop((int) $shop['id']),
            'product' => $product, 'options' => $product ? $model->options($productId) : [],
            'categories' => (new MenuCategory())->forShop((int) $shop['id']),
            'csrfToken' => Csrf::token(), 'error' => $error,
        ]);
    }

    public function index(string $id): void
    {
        $context = $this->context($id);
        if ($context) $this->render($context[0]);
    }

    public function edit(string $id, string $product): void
    {
        $context = $this->context($id);
        if (!$context) return;
        $pid = Validator::positiveInt($product);
        if ($pid === null) { http_response_code(404); View::render('error', ['status' => 404]); return; }
        $this->render($context[0], $pid);
    }

    public function save(string $id, array $data = []): void
    {
        $context = $this->context($id);
        if (!$context) return;
        [$shop, $user] = $context;
        if (!Csrf::verify($data['csrf_token'] ?? null)) { http_response_code(403); View::render('error', ['status' => 403]); return; }
        $sid = (int) $shop['id'];
        $pid = Validator::positiveInt($data['product_id'] ?? null);
        $model = new Product();
        try {
            $action = $data['action'] ?? '';
            if ($action === 'product') {
                if (array_key_exists('product_id', $data) && $pid === null) throw new InvalidArgumentException('Produit invalide.');
                $category = $data['category_id'] ?? '';
                $categoryId = $category === '' ? null : Validator::positiveInt($category);
                if ($category !== '' && $categoryId === null) throw new InvalidArgumentException('Catégorie invalide.');
                $pid = $model->saveForShop($sid, $user['id'], $pid, [
                    'name' => CatalogRules::text($data['name'] ?? null, 150),
                    'price' => CatalogRules::decimal(CatalogRules::cents($data['price'] ?? null)),
                    'description' => CatalogRules::text($data['description'] ?? '', 5000, false),
                    'image_url' => CatalogRules::image($data['image_url'] ?? ''),
                    'category_id' => $categoryId, 'is_active' => (int) (($data['is_active'] ?? '') === '1'),
                ]);
                View::notify('Produit enregistré.');
            } elseif ($action === 'option' && $pid !== null) {
                $optionId = Validator::positiveInt($data['option_id'] ?? null);
                if (array_key_exists('option_id', $data) && $optionId === null) throw new InvalidArgumentException('Option invalide.');
                if (!in_array($data['type'] ?? null, CatalogRules::TYPES, true)) throw new InvalidArgumentException('Type d’option invalide.');
                $model->saveOption($sid, $user['id'], $pid, $optionId, [
                    'type' => $data['type'], 'name' => CatalogRules::text($data['name'] ?? null, 100),
                    'price_delta' => CatalogRules::decimal(CatalogRules::cents($data['price_delta'] ?? null)),
                    'is_active' => (int) (($data['is_active'] ?? '') === '1'),
                ]);
                View::notify('Option enregistrée.');
            } else throw new InvalidArgumentException('Action invalide.');
        } catch (InvalidArgumentException $error) {
            http_response_code(422); $this->render($shop, $pid, $error->getMessage()); return;
        } catch (PDOException $error) {
            if ((int) ($error->errorInfo[1] ?? 0) !== 1062) throw $error;
            http_response_code(422); $this->render($shop, $pid, 'Une option de ce type et de ce nom existe déjà.'); return;
        }
        View::redirect('mes-cremeries/' . $sid . '/produits/' . $pid);
    }
}
