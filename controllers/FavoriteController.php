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
        $json = str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
        $user = Auth::requireUser([], $json);
        if ($user === null) return;

        if (!Csrf::verify($data['csrf_token'] ?? null)) {
            $this->failure(403, 'Action non autorisée ou session expirée.', $json);
            return;
        }

        $shopId = Validator::positiveInt($id);

        $shop = $shopId === null ? null : (new Shop())->findActiveById($shopId);
        if ($shop === null) {
            $this->failure(404, 'Crèmerie introuvable.', $json);
            return;
        }

        if ($add && !Auth::canInteractWithShop($user, (int) $shop['owner_id'])) {
            $this->failure(403, 'Tu ne peux pas ajouter ta propre crèmerie.', $json);
            return;
        }

        $favorites = new Favorite();
        $userId = (int) $user['id'];

        if ($add) {
            $favorites->addForUser($userId, $shopId);
        } else {
            $favorites->removeForUser($userId, $shopId);
        }

        if ($json) {
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-store');
            echo json_encode(['favorite' => $favorites->existsForUser($userId, $shopId)], JSON_THROW_ON_ERROR);
            return;
        }
        View::notify($add ? 'Crèmerie ajoutée aux favoris.' : 'Crèmerie retirée des favoris.');
        View::redirect('shops/' . $shopId);
    }
    private function failure(int $status, string $message, bool $json): void
    {
        http_response_code($status);
        if ($json) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['error' => $message], JSON_UNESCAPED_UNICODE);
        } else View::render('error', ['status' => $status]);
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
