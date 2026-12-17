<?php

namespace App\Controllers;

use App\Models\User;
use App\Providers\Auth;
use App\Providers\AdminFilters;
use App\Providers\View;
use App\Providers\Csrf;
use App\Providers\Validator;
use App\Providers\PasswordPolicy;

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

    public function index(array $data = []): void
    {
        $adminId = $this->requireAdminId();

        if ($adminId === null) {
            return;
        }

        $this->renderUsers($adminId, null, $data);
    }

    public function update(string $id, array $data = []): void
    {
        $adminId = $this->requireAdminId();

        if ($adminId === null) {
            return;
        }

        $filters = AdminFilters::normalize(is_array($data['filters'] ?? null) ? $data['filters'] : []);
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
            $this->renderUsers($adminId, 'Choisis un rôle et un statut valides.', $filters);
            return;
        }

        if (!(new User())->updateAccessForAdmin($adminId, $userId, $role, $status)) {
            $this->renderUsers($adminId, 'Aucune modification enregistrée. Un compte lié à des crèmeries, même archivées, doit rester propriétaire.', $filters);
            return;
        }

        View::notify('Accès utilisateur mis à jour.');
        View::redirect('admin/utilisateurs?' . http_build_query($filters));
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

    private function renderUsers(int $adminId, ?string $error = null, array $data = []): void
    {
        $filters = AdminFilters::normalize($data);
        $result = (new User())->pageForAdmin($filters);
        $filters['page'] = $result['pagination']['page'];
        View::render('admin-users', [
            'users' => $result['items'],
            'filters' => $filters,
            'pagination' => $result['pagination'],
            'adminId' => $adminId,
            'roles' => self::ROLES,
            'statusOptions' => self::STATUSES,
            'csrfToken' => Csrf::token(),
            'adminUsersError' => $error,
            'passwordResetSuccess' => $_SESSION['admin_password_reset_success'] ?? false,
        ]);

        unset($_SESSION['admin_password_reset_success']);
    }
    public function resetPassword(string $id, array $data = []): void
    {
        $adminId = $this->requireAdminId();

        if ($adminId === null) {
            return;
        }

        $filters = AdminFilters::normalize(is_array($data['filters'] ?? null) ? $data['filters'] : []);
        $token = $data['csrf_token'] ?? null;

        if (!is_string($token) || !Csrf::verify($token)) {
            http_response_code(403);
            View::render('error', ['status' => 403]);
            return;
        }

        $userId = Validator::positiveInt($id);
        $adminPassword = $data['admin_password'] ?? null;
        $newPassword = $data['new_password'] ?? null;
        $confirmation = $data['password_confirmation'] ?? null;

        if (
            $userId === null
            || !is_string($adminPassword)
            || !is_string($newPassword)
            || $newPassword !== $confirmation
            || strlen($newPassword) > 72
            || str_contains($newPassword, "\0")
            || !PasswordPolicy::valid($newPassword)
        ) {
            http_response_code(422);
            $this->renderUsers($adminId, 'Vérifie les champs et les règles du nouveau mot de passe.', $filters);
            return;
        }

        if (!(new User())->resetPasswordForAdmin($adminId, $userId, $adminPassword, $newPassword)) {
            http_response_code(422);
            $this->renderUsers($adminId, 'Réinitialisation impossible. Vérifie ton mot de passe administrateur.', $filters);
            return;
        }

        $_SESSION['admin_password_reset_success'] = true;
        View::notify('Mot de passe réinitialisé.');
        View::redirect('admin/utilisateurs?' . http_build_query($filters));
    }
}
