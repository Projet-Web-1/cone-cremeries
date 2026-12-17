<?php

namespace App\Providers;

use App\Models\User;
use PDO;

/** Autorisations côté serveur : le rôle provient toujours de la BDD. */
final class Auth
{
    public static function user(): ?array
    {
        // Le rôle est lu en BDD, jamais depuis une ancienne valeur de session.
        unset($_SESSION['user_role']);
        $id = Validator::positiveInt($_SESSION['user_id'] ?? null);
        if ($id === null) {
            return null;
        }

        $model = new User();
        $stmt = $model->prepare("SELECT id, first_name, last_name, role FROM users WHERE id = :id AND status = 'active'");
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $user = $stmt->fetch();
        if ($user === false) {
            unset($_SESSION['user_id'], $_SESSION['csrf_token']);
            return null;
        }
        $user['id'] = (int) $user['id'];
        return $user;
    }

    /** Retourne le compte autorisé ou répond 401/403 pour une API, redirige le visiteur pour une page. */
    public static function requireUser(array $roles = [], bool $json = false): ?array
    {
        $user = self::user();
        if ($user !== null && ($roles === [] || in_array($user['role'], $roles, true))) {
            return $user;
        }
        if ($user === null && !$json) {
            View::redirect('se-connecter');
            return null;
        }
        $status = $user === null ? 401 : 403;
        http_response_code($status);
        if ($json) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['error' => $status === 401 ? 'Connexion requise.' : 'Accès interdit.'], JSON_UNESCAPED_UNICODE);
        } else {
            View::render('error', ['status' => $status]);
        }
        return null;
    }

    /** Être propriétaire exige à la fois le rôle et le lien avec l'établissement. */
    public static function isShopOwner(?array $user, int $ownerId): bool
    {
        return ($user['role'] ?? null) === 'owner'
            && $ownerId > 0
            && (int) ($user['id'] ?? 0) === $ownerId;
    }

    /** Un propriétaire ne peut agir que sur sa propre crèmerie ; admin : accès global. */
    public static function canManageShop(array $user, int $ownerId): bool
    {
        return $user['role'] === 'admin' || self::isShopOwner($user, $ownerId);
    }

    /** Un compte ne peut pas évaluer ni ajouter son propre établissement. */
    public static function canInteractWithShop(array $user, int $ownerId): bool
    {
        return in_array($user['role'] ?? '', ['customer', 'owner', 'admin'], true)
            && (int) ($user['id'] ?? 0) > 0
            && (int) $user['id'] !== $ownerId;
    }

    /** Les commandes personnelles restent accessibles après une promotion en propriétaire. */
    public static function ownsOrder(array $user, ?int $orderUserId): bool
    {
        return in_array($user['role'], ['customer', 'owner'], true)
            && $orderUserId !== null && (int) $user['id'] === $orderUserId;
    }
}