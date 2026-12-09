<?php

namespace App\Controllers;

use App\Models\User;
use App\Providers\Auth;
use App\Providers\View;
use App\Providers\Csrf;
use App\Providers\Validator;

class AdminUserController
{
    private const ROLES = [
        'customer' => 'Client',
        'owner' => 'Propriétaire',
        'admin' => 'Administrateur',
    ];

    private const STATUSES = [
        'active' => 'Actif',
        'inactive' => 'Inactif',
        'suspended' => 'Suspendu',
    ];

    public function index(): void
    {
        $adminId = $this->requireAdminId();

        if ($adminId === null) {
            return;
        }

        $this->renderUsers($adminId);
    }

    public function update(string $id, array $data = []): void
    {
        $adminId = $this->requireAdminId();

        if ($adminId === null) {
            return;
        }

        $token = $data['csrf_token'] ?? null;

        if (!is_string($token) || !Csrf::verify($token)) {
            http_response_code(403);
            View::render('error', ['status' => 403]);
            return;
        }

        $userId = Validator::positiveInt($id);
        $role = $data['role'] ?? null;
        $status = $data['status'] ?? null;

        if ($userId === null || $userId === $adminId) {
            http_response_code(403);
            View::render('error', ['status' => 403]);
            return;
        }

        if (
            !is_string($role) || !isset(self::ROLES[$role])
            || !is_string($status) || !isset(self::STATUSES[$status])
        ) {
            http_response_code(422);
            $this->renderUsers($adminId, 'Choisis un rôle et un statut valides.');
            return;
        }

        (new User())->updateAccessForAdmin($adminId, $userId, $role, $status);

        View::redirect('admin/utilisateurs');
    }

    private function requireAdminId(): ?int
    {
        $currentUser = Auth::user();

        if ($currentUser === null) {
            View::redirect('se-connecter');
            return null;
        }

        if (($currentUser['role'] ?? null) !== 'admin') {
            http_response_code(403);
            View::render('error', ['status' => 403]);
            return null;
        }

        return (int) $currentUser['id'];
    }

    private function renderUsers(int $adminId, ?string $error = null): void
    {
        View::render('admin-users', [
            'users' => (new User())->listForAdmin(),
            'adminId' => $adminId,
            'roles' => self::ROLES,
            'statusOptions' => self::STATUSES,
            'csrfToken' => Csrf::token(),
            'adminUsersError' => $error,
        ]);
    }
}
