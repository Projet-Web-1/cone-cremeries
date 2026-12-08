<?php

namespace App\Providers;

/** Règles partagées par l'inscription et l'API. */
final class PasswordPolicy
{
    public static function criteria(mixed $password): array
    {
        $p = is_string($password) ? $password : '';
        return [
            'length' => preg_match_all('/./us', $p) >= 8,
            'lowercase' => preg_match('/[a-z]/', $p) === 1,
            'uppercase' => preg_match('/[A-Z]/', $p) === 1,
            'digit' => preg_match('/[0-9]/', $p) === 1,
            'symbol' => preg_match('/[!@#$%?&*()]/', $p) === 1,
            'maxBytes' => strlen($p) <= 72 && !str_contains($p, "\0"),
        ];
    }

    public static function valid(mixed $password): bool
    {
        return is_string($password) && !in_array(false, self::criteria($password), true);
    }
}
