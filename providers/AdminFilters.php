<?php

namespace App\Providers;

class AdminFilters
{
    public const PER_PAGE = 25;

    public static function normalize(array $data, bool $shops = false): array
    {
        $q = is_string($data['q'] ?? null) ? trim($data['q']) : '';
        if (strlen($q) > 200) {
            $q = '';
        }
        $allowedStatuses = $shops ? ['active', 'archived'] : ['active', 'inactive', 'suspended'];
        $filters = [
            'q' => $q,
            'status' => in_array($data['status'] ?? '', $allowedStatuses, true) ? $data['status'] : '',
            'page' => max(1, min(1000000, Validator::positiveInt($data['page'] ?? null) ?? 1)),
        ];
        if ($shops) {
            $filters['owner_id'] = Validator::positiveInt($data['owner_id'] ?? null) ?? '';
        } else {
            $filters['role'] = in_array($data['role'] ?? '', ['customer', 'owner', 'admin'], true) ? $data['role'] : '';
        }
        return $filters;
    }

    public static function pagination(int $total, int $page): array
    {
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min($page, $pages);
        return ['total' => $total, 'page' => $page, 'pages' => $pages, 'offset' => ($page - 1) * self::PER_PAGE];
    }
}
