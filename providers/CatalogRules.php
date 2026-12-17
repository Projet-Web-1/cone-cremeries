<?php

namespace App\Providers;

use InvalidArgumentException;

/** Règles partagées par le catalogue et le panier. Prix exprimés en cents. */
final class CatalogRules
{
    public const TYPES = ['size', 'flavor', 'topping'];

    public static function text(mixed $value, int $max, bool $required = true): string
    {
        if (!is_string($value)) throw new InvalidArgumentException('Texte invalide.');
        $value = trim($value);
        $length = preg_match_all('/./us', $value);
        if ($length === false || $length > $max || ($required && $value === '')) {
            throw new InvalidArgumentException('Texte invalide ou trop long (maximum ' . $max . ' caractères).');
        }
        return $value;
    }

    public static function cents(mixed $value): int
    {
        if (!is_string($value) && !is_int($value)) throw new InvalidArgumentException('Prix invalide.');
        $value = str_replace(',', '.', trim((string) $value));
        if (!preg_match('/\A[0-9]{1,8}(?:\.[0-9]{1,2})?\z/', $value)) {
            throw new InvalidArgumentException('Prix positif ou nul, avec au plus deux décimales.');
        }
        $parts = explode('.', $value, 2);
        return (int) $parts[0] * 100 + (int) str_pad($parts[1] ?? '', 2, '0');
    }

    public static function decimal(int $cents): string
    {
        return intdiv($cents, 100) . '.' . str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }

    public static function image(mixed $value): ?string
    {
        $url = self::text($value, 2048, false);
        if ($url === '') return null;
        // Les images du jeu de démonstration utilisent des chemins locaux /public/assets/.
        if (preg_match('~\A/public/assets/[a-zA-Z0-9_./% -]+\z~', $url) && !str_contains(rawurldecode($url), '..') && !str_contains(rawurldecode($url), '\\')) return $url;
        if (filter_var($url, FILTER_VALIDATE_URL) && in_array(strtolower((string) parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true)) return $url;
        throw new InvalidArgumentException('Utilise une URL HTTP(S) ou un chemin /public/assets/.');
    }

    public static function quantity(mixed $value): int
    {
        $qty = Validator::positiveInt($value);
        if ($qty === null || $qty > 99) throw new InvalidArgumentException('Quantité de 1 à 99 requise.');
        return $qty;
    }

    /** Un format et une saveur au maximum, plusieurs suppléments, aucun doublon. */
    public static function selection(array $available, mixed $selected): array
    {
        if (!is_array($selected) || count($selected) > 30) throw new InvalidArgumentException('Options invalides.');
        $byId = [];
        foreach ($available as $option) $byId[(int) $option['id']] = $option;
        $result = [];
        $types = [];
        foreach ($selected as $value) {
            // Les radios facultatifs envoient une chaîne vide pour « standard ».
            if ($value === '') continue;
            $id = Validator::positiveInt($value);
            if ($id === null || !isset($byId[$id]) || isset($result[$id])) throw new InvalidArgumentException('Une option choisie est invalide ou indisponible.');
            $option = $byId[$id];
            $type = $option['type'];
            if (!in_array($type, self::TYPES, true) || ($type !== 'topping' && isset($types[$type]))) throw new InvalidArgumentException('Choisis au maximum un format et une saveur.');
            $types[$type] = true;
            $result[$id] = $option;
        }
        ksort($result);
        return array_values($result);
    }

    public static function unitCents(array $product, array $options): int
    {
        $sum = self::cents($product['price']);
        foreach ($options as $option) $sum += self::cents($option['price_delta']);
        return $sum;
    }
}
