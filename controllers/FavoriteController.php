<?php

namespace App\Controllers;

use App\Models\Favorite;
use App\Models\Shop;
use App\Providers\Auth;
use App\Providers\Csrf;
use App\Providers\Validator;
use App\Providers\View;

class FavoriteController
{
    public function add(string $id, array $data = []): void
    {
        $this->changeFavorite($id, $data, true);
    }

    public function remove(string $id, array $data = []): void
    {
        $this->changeFavorite($id, $data, false);
    }

    private function changeFavorite(string $id, array $data, bool $add): void
    {
        $user = Auth::user();

        if ($user === null) {
            View::redirect('se-connecter');
            return;
        }

        if (!Csrf::verify($data['csrf_token'] ?? null)) {
            http_response_code(403);
            View::render('error', ['status' => 403]);
            return;
        }

        $shopId = Validator::positiveInt($id);

        if ($shopId === null || (new Shop())->findActiveById($shopId) === null) {
            http_response_code(404);
            View::render('error', ['status' => 404]);
            return;
        }

        $favorites = new Favorite();
        $userId = (int) $user['id'];

        if ($add) {
            $favorites->addForUser($userId, $shopId);
        } else {
            $favorites->removeForUser($userId, $shopId);
        }

        View::redirect('shops/' . $shopId);
    }
    public function index(): void
    {
        $user = Auth::user();

        if ($user === null) {
            View::redirect('se-connecter');
            return;
        }

        View::render('favorites', [
            'shops' => (new Favorite())->findActiveShopsForUser((int) $user['id']),
        ]);
    }
}
