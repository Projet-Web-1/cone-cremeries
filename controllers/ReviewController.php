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

        $rating = Validator::positiveInt($data['rating'] ?? null);
        $comment = $data['comment'] ?? '';
        $comment = is_string($comment) ? trim($comment) : '';

        if ($rating === null || $rating > 5 || $comment === '' || mb_strlen($comment) > 1000) {
            $this->redirectWithError(
                $shopId,
                'Choisis une note de 1 à 5 et écris un commentaire de 1 à 1 000 caractères.'
            );
            return;
        }

        try {
            $published = (new Review())->publishForUser(
                (int) $user['id'],
                $shopId,
                $rating,
                $comment
            );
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

        View::notify('Avis publié.');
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
