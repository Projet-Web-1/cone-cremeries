<?php

namespace App\Providers;

use App\Models\Product;
use InvalidArgumentException;

/** Panier en session, isolé par compte. Aucun montant fourni par le navigateur n'est utilisé. */
final class Cart
{
    public static function items(int $userId): array
    {
        return $_SESSION['cone_cart'][$userId] ?? [];
    }

    public static function add(int $userId, int $shopId, int $productId, array $optionIds, int $quantity): void
    {
        $items = self::items($userId);
        if ($items && reset($items)['shop_id'] !== $shopId) throw new InvalidArgumentException('Ton panier contient des produits d’une autre crèmerie. Vide-le avant de changer d’établissement.');
        sort($optionIds, SORT_NUMERIC);
        $key = hash('sha256', $shopId . ':' . $productId . ':' . implode(',', $optionIds));
        if (!isset($items[$key]) && count($items) >= 50) throw new InvalidArgumentException('Le panier est limité à 50 lignes.');
        $quantity = CatalogRules::quantity($quantity + ($items[$key]['quantity'] ?? 0));
        $items[$key] = ['shop_id' => $shopId, 'product_id' => $productId, 'option_ids' => $optionIds, 'quantity' => $quantity];
        $_SESSION['cone_cart'][$userId] = $items;
        unset($_SESSION['cone_checkout'][$userId]);
    }

    /** Remplace une ligne en conservant le panier intact si la nouvelle quantité est invalide. */
    public static function replace(int $userId, string $key, array $optionIds, int $quantity): void
    {
        $items = self::items($userId);
        if (!isset($items[$key])) throw new InvalidArgumentException('Ligne introuvable.');
        $item = $items[$key];
        $quantity = CatalogRules::quantity($quantity);
        sort($optionIds, SORT_NUMERIC);
        $newKey = hash('sha256', $item['shop_id'] . ':' . $item['product_id'] . ':' . implode(',', $optionIds));
        unset($items[$key]);
        $quantity = CatalogRules::quantity($quantity + ($items[$newKey]['quantity'] ?? 0));
        $items[$newKey] = [
            'shop_id' => $item['shop_id'], 'product_id' => $item['product_id'],
            'option_ids' => $optionIds, 'quantity' => $quantity,
        ];
        $_SESSION['cone_cart'][$userId] = $items;
        unset($_SESSION['cone_checkout'][$userId]);
    }

    public static function change(int $userId, mixed $key, mixed $quantity): void
    {
        $items = self::items($userId);
        if (!is_string($key) || !isset($items[$key])) throw new InvalidArgumentException('Ligne introuvable.');
        $items[$key]['quantity'] = CatalogRules::quantity($quantity);
        $_SESSION['cone_cart'][$userId] = $items;
        unset($_SESSION['cone_checkout'][$userId]);
    }

    /** Articles retirés avant confirmation : ce ne sont pas des commandes. */
    public static function removed(int $userId): array
    {
        return $_SESSION['cone_cart_removed'][$userId] ?? [];
    }

    private static function remember(int $userId, array $items): void
    {
        $removed = self::removed($userId);
        foreach ($items as $item) $removed[bin2hex(random_bytes(12))] = $item;
        $_SESSION['cone_cart_removed'][$userId] = array_slice($removed, -20, null, true);
    }

    public static function remove(int $userId, mixed $key): void
    {
        $items = self::items($userId);
        if (!is_string($key) || !isset($items[$key])) throw new InvalidArgumentException('Ligne introuvable.');
        self::remember($userId, [$items[$key]]);
        unset($_SESSION['cone_cart'][$userId][$key], $_SESSION['cone_checkout'][$userId]);
    }

    public static function discard(int $userId): void
    {
        self::remember($userId, self::items($userId));
        self::clear($userId);
    }

    public static function removedSummary(int $userId, Product $model): array
    {
        $result = [];
        foreach (array_reverse(self::removed($userId), true) as $key => $item) {
            $summary = self::summarize($userId, [$key => $item], [$model, 'available'], fn(int $id) => $model->options($id, true));
            $result[] = $summary['lines'][0] + ['shop_name' => $summary['shop']['name'] ?? 'Crèmerie indisponible'];
        }
        return $result;
    }

    /** Réintroduire toutes les lignes ou aucune, avec validation et prix du catalogue courant. */
    public static function addMany(int $userId, array $lines, Product $model): void
    {
        $summary = self::summarize($userId, $lines, [$model, 'available'], fn(int $id) => $model->options($id, true));
        if (!$summary['valid']) throw new InvalidArgumentException('Un produit ou une option n’est plus disponible. Ton panier n’a pas changé.');
        $before = self::items($userId);
        $checkout = $_SESSION['cone_checkout'][$userId] ?? null;
        try {
            foreach ($lines as $line) self::add($userId, $line['shop_id'], $line['product_id'], $line['option_ids'], $line['quantity']);
        } catch (InvalidArgumentException $error) {
            $_SESSION['cone_cart'][$userId] = $before;
            if ($checkout !== null) $_SESSION['cone_checkout'][$userId] = $checkout;
            else unset($_SESSION['cone_checkout'][$userId]);
            throw $error;
        }
    }

    public static function restore(int $userId, mixed $key, Product $model): void
    {
        $removed = self::removed($userId);
        if (!is_string($key) || !isset($removed[$key])) throw new InvalidArgumentException('Article retiré introuvable.');
        self::addMany($userId, [$removed[$key]], $model);
        unset($_SESSION['cone_cart_removed'][$userId][$key]);
    }

    public static function clear(int $userId): void
    {
        unset($_SESSION['cone_cart'][$userId], $_SESSION['cone_checkout'][$userId]);
    }

    public static function count(int $userId): int
    {
        return array_sum(array_column(self::items($userId), 'quantity'));
    }

    // Le jeton est associé au contenu et aux prix réellement affichés.
    public static function checkoutToken(int $userId, array $summary): ?string
    {
        if (!$summary['valid']) {
            unset($_SESSION['cone_checkout'][$userId]);
            return null;
        }
        $fingerprint = self::fingerprint($summary);
        $saved = $_SESSION['cone_checkout'][$userId] ?? null;
        if (($saved['fingerprint'] ?? null) !== $fingerprint) {
            $saved = ['token' => bin2hex(random_bytes(32)), 'fingerprint' => $fingerprint];
            $_SESSION['cone_checkout'][$userId] = $saved;
        }
        return $saved['token'];
    }

    public static function checkoutFingerprint(int $userId, string $token): ?string
    {
        $saved = $_SESSION['cone_checkout'][$userId] ?? [];
        return hash_equals($saved['token'] ?? '', $token) ? ($saved['fingerprint'] ?? null) : null;
    }

    public static function fingerprint(array $summary): string
    {
        return hash('sha256', serialize([$summary['shop'], $summary['lines'], $summary['total']]));
    }

    /** Relire le catalogue à chaque consultation ; les lignes indisponibles restent supprimables. */
    public static function summary(int $userId, Product $model): array
    {
        // Présentation uniquement : les images ne font pas partie de l'empreinte du devis.
        $productImages = [];
        $summary = self::summarize($userId, self::items($userId),
            function (int $shopId, int $productId) use ($model, &$productImages): ?array {
                $product = $model->available($shopId, $productId);
                $productImages[$productId] = $product['image_url'] ?? null;
                return $product;
            },
            fn(int $id) => $model->options($id, true)
        );
        return $summary + ['productImages' => $productImages];
    }

    /** Même calcul à l'affichage et dans la transaction de commande. */
    public static function summarize(int $userId, array $items, callable $available, callable $getOptions): array
    {
        $lines = [];
        $total = 0;
        $valid = true;
        $shop = null;
        foreach ($items as $key => $item) {
            $product = $available($item['shop_id'], $item['product_id']);
            $line = $item + ['key' => $key, 'name' => $product['name'] ?? 'Produit indisponible', 'options' => [], 'base_price' => null, 'unit' => null, 'subtotal' => null, 'error' => null, 'can_edit' => $product !== null && (int) $product['owner_id'] !== $userId];
            try {
                if (!$product || (int) $product['owner_id'] === $userId) throw new InvalidArgumentException('Ce produit n’est plus disponible pour ton compte.');
                if ($shop !== null && $shop['id'] !== $item['shop_id']) throw new InvalidArgumentException('Une seule crèmerie par commande.');
                $shop = ['id' => $item['shop_id'], 'name' => $product['shop_name']];
                $options = CatalogRules::selection($getOptions($item['product_id']), $item['option_ids']);
                $unit = CatalogRules::unitCents($product, $options);
                $subtotal = $unit * $item['quantity'];
                $line['options'] = $options;
                $line['base_price'] = CatalogRules::decimal(CatalogRules::cents($product['price']));
                $line['unit'] = CatalogRules::decimal($unit);
                $line['subtotal'] = CatalogRules::decimal($subtotal);
                $total += $subtotal;
            } catch (InvalidArgumentException $error) {
                $line['error'] = $error->getMessage();
                $valid = false;
            }
            $lines[] = $line;
        }
        return ['lines' => $lines, 'shop' => $shop, 'total' => CatalogRules::decimal($total), 'valid' => $valid && $lines !== []];
    }
}
