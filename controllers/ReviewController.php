<?php

namespace App\Controllers;

use App\Models\Review;
use App\Models\Shop;
use App\Providers\Auth;
use App\Providers\Csrf;
use App\Providers\Validator;
use App\Providers\View;

class ReviewController
{
    public function publish(string $id, array $data = []): void
    {
        $this->save($id, $data, false);
    }

    public function update(string $id, array $data = []): void
    {
        $this->save($id, $data, true);
    }

    private function save(string $id, array $data, bool $editing): void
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

        $shop = $shopId === null ? null : (new Shop())->findActiveById($shopId);
        if ($shop === null) {
            http_response_code(404);
            View::render('error', ['status' => 404]);
            return;
        }

        if (!Auth::canInteractWithShop($user, (int) $shop['owner_id'])) {
            http_response_code(403);
            View::render('error', ['status' => 403]);
            return;
        }

        $rating = Validator::reviewRating($data['rating'] ?? null);
        $comment = $data['comment'] ?? '';
        $comment = is_string($comment) ? trim($comment) : '';

        if ($rating === null || $comment === '' || mb_strlen($comment) > 1000) {
            $this->redirectWithError(
                $shopId,
                'Choisis une note de 1 à 5 par pas de 0,5 et écris un commentaire de 1 à 1 000 caractères.'
            );
            return;
        }

        try {
            $model = new Review();
            $published = $editing
                ? $model->updateForUser((int) $user['id'], $shopId, $rating, $comment)
                : $model->publishForUser((int) $user['id'], $shopId, $rating, $comment);
        } catch (\PDOException $exception) {
            if ((int) ($exception->errorInfo[1] ?? 0) !== 1062) {
                throw $exception;
            }

            $this->redirectWithError($shopId, 'Tu as déjà publié un avis sur cette crèmerie.');
            return;
        }

        if (!$published) {
            http_response_code(404);
            View::render('error', ['status' => 404]);
            return;
        }

        View::notify($editing ? 'Avis modifié.' : 'Avis publié.');
        View::redirect('shops/' . $shopId . '#shop-reviews-title');
    }

    public function delete(string $id, array $data = []): void
    {
        $user = Auth::requireUser();
        if ($user === null) {
            return;
        }
        if (!Csrf::verify($data['csrf_token'] ?? null)) {
            http_response_code(403);
            View::render('error', ['status' => 403]);
            return;
        }
        $shopId = Validator::positiveInt($id);
        if ($shopId === null || !(new Review())->deleteForUser((int) $user['id'], $shopId)) {
            http_response_code(404);
            View::render('error', ['status' => 404]);
            return;
        }
        View::notify('Avis supprimé.');
        View::redirect('shops/' . $shopId . '#shop-reviews-title');
    }

    private function redirectWithError(int $shopId, string $message): void
    {
        $_SESSION['review_error'] = [
            'shop_id' => $shopId,
            'message' => $message,
        ];

        View::redirect('shops/' . $shopId . '#review-title-' . $shopId);
    }
}
