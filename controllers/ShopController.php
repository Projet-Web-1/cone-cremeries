<?php

namespace App\Controllers;

use App\Models\Shop;
use App\Providers\Validator;
use App\Providers\View;
use App\Models\Favorite;
use App\Providers\Auth;
use App\Providers\Csrf;
use App\Models\Review;

class ShopController
{
    public function show(string $id): void
    {
        $shopId = Validator::positiveInt($id);

        if ($shopId !== null) {
            $shopModel = new Shop();
            $shop = $shopModel->findActiveById($shopId);

            if ($shop !== null) {
                $reviews = $shopModel->findReviews($shopId);
                $reviewCount = count($reviews);
                $userId = $_SESSION['user_id'] ?? null;
                $currentUser = Auth::user();
                $role = $currentUser['role'] ?? null;

                $canManageShop = $role === 'admin'
                    || (
                        $role === 'owner'
                        && (int) ($currentUser['id'] ?? 0) === (int) $shop['owner_id']
                    );
                $isFavorite = $currentUser !== null
                    && (new Favorite())->existsForUser((int) $currentUser['id'], $shopId);
                $ownReview = $currentUser === null ? null
                    : (new Review())->findForUser((int) $currentUser['id'], $shopId);

                $reviewError = null;
                $storedReviewError = $_SESSION['review_error'] ?? null;

                if (($storedReviewError['shop_id'] ?? null) === $shopId) {
                    $reviewError = $storedReviewError['message'];
                    unset($_SESSION['review_error']);
                }
                View::render('shop-detail', [
                    'shop' => $shop,
                    'shopCategories' => $shopModel->findCategoryNames($shopId),
                    'shopHours' => \App\Providers\ShopSchedule::grouped($hours = $shopModel->hours($shopId)),
                    'hasShopHours' => $hours !== [],
                    'dayNames' => \App\Providers\ShopSchedule::DAYS,
                    'isOpenNow' => \App\Providers\ShopSchedule::isOpen($hours, $shop['timezone']),
                    'archiveCsrfToken' => $canManageShop ? \App\Providers\Csrf::token() : null,
                    'canManageShop' => $canManageShop,
                    'images' => $shopModel->findImages($shopId),
                    'reviews' => $reviews,
                    'reviewAverage' => $reviewCount > 0
                        ? array_sum(array_column($reviews, 'rating')) / $reviewCount
                        : null,
                    'hasReview' => $ownReview !== null,
                    'ownReview' => $ownReview,
                    'canInteractWithShop' => $currentUser !== null
                        && Auth::canInteractWithShop($currentUser, (int) $shop['owner_id']),
                    'reviewError' => $reviewError,
                    'reviewCsrfToken' => $currentUser !== null ? Csrf::token() : null,
                    'isFavorite' => $isFavorite,
                    'favoriteCsrfToken' => $currentUser !== null ? Csrf::token() : null,
                ]);

                return;
            }
        }

        http_response_code(404);
        View::render('error', ['status' => 404]);
    }
    /**
     * Affiche le menu de la crèmerie demandée.
     *
     * Renvoie la page d'erreur 404 si l'identifiant est invalide
     * ou si la crèmerie est introuvable ou inactive.
     *
     * @param string $id Identifiant de la crèmerie extrait de l'URL.
     * @param array<string, mixed> $data Paramètres de requête transmis par le routeur.
     *     Ce tableau servira à appliquer le filtre de catégorie.
     * @return void
     */
    public function menu(string $id, array $data = []): void
    {
        $shopId = Validator::positiveInt($id);

        if ($shopId !== null) {
            $shopModel = new Shop();
            $shop = $shopModel->findActiveById($shopId);

            if ($shop !== null) {
                $categories = $shopModel->findMenuCategories($shopId);
                $categoryId = Validator::positiveInt($data['category_id'] ?? null);
                $categoryIds = array_map('intval', array_column($categories, 'id'));

                if (!in_array($categoryId, $categoryIds, true)) {
                    $categoryId = null;
                }

                View::render('shop-menu', [
                    'shop' => $shop,
                    'categories' => $categories,
                    'products' => $shopModel->findMenuProducts($shopId, $categoryId),
                    'selectedCategoryId' => $categoryId,
                    'images' => $shopModel->findImages($shopId),
                ]);

                return;
            }
        }

        http_response_code(404);
        View::render('error', ['status' => 404]);
    }
}
