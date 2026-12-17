<?php

namespace App\Controllers;

use App\Models\User;
use App\Providers\View;
use App\Models\City;
use App\Models\Province;
use App\Providers\Csrf;
use App\Providers\Validator;
use App\Providers\AvatarUpload;
use App\Providers\PasswordPolicy;
use App\Providers\SecureTransport;

class ProfileController
{
    private function renderProfile(string $template, array $extra = []): void
    {
        $userId = $_SESSION['user_id'] ?? null;

        if (!is_int($userId) || $userId < 1) {
            View::redirect('se-connecter');
            return;
        }

        $profile = (new User())->findProfileByUserId($userId);

        if ($profile === null) {
            unset($_SESSION['user_id']);
            View::redirect('se-connecter');
            return;
        }

        $data = ['profile' => $profile];

        if ($template === 'profile-edit') {
            $provinceId = (int) ($profile['province_id'] ?? 0);
            $data['csrfToken'] = Csrf::token();
            $data['passwordUpdated'] = $_SESSION['profile_password_updated'] ?? false;
            unset($_SESSION['profile_password_updated']);
            $data['avatarUpdated'] = $_SESSION['profile_avatar_updated'] ?? false;
            unset($_SESSION['profile_avatar_updated']);
            $data['provinces'] = (new Province())->select('name');
            $data['cities'] = $provinceId > 0
                ? (new City())->selectByProvince($provinceId)
                : [];
            // Liste complète par province pour la sélection native sans JavaScript.
            $data['citiesByProvince'] = [];
            foreach ((new City())->select('name') as $city) {
                $data['citiesByProvince'][(int) $city['province_id']][] = $city;
            }
        }

        View::render($template, array_merge($data, $extra));
    }
    public function show(): void
    {
        $this->renderProfile('profile');
    }

    public function edit(): void
    {
        $this->renderProfile('profile-edit');
    }
    public function update(array $data = []): void
    {
        $userId = $_SESSION['user_id'] ?? null;

        if (!is_int($userId) || $userId < 1) {
            View::redirect('se-connecter');
            return;
        }

        if (!Csrf::verify($data['csrf_token'] ?? null)) {
            http_response_code(403);
            View::render('error', ['status' => 403]);
            return;
        }

        $user = new User();
        $currentProfile = $user->findProfileByUserId($userId);

        if ($currentProfile === null) {
            unset($_SESSION['user_id']);
            View::redirect('se-connecter');
            return;
        }

        $fields = [];
        foreach (['first_name', 'last_name', 'email', 'phone', 'address', 'postal_code'] as $key) {
            $value = $data[$key] ?? '';
            $fields[$key] = is_string($value) ? trim($value) : '';
        }

        $fields['email'] = strtolower($fields['email']);

        if (
            $fields['first_name'] === '' || mb_strlen($fields['first_name']) > 100
            || $fields['last_name'] === '' || mb_strlen($fields['last_name']) > 100
            || strlen($fields['email']) > 255
            || filter_var($fields['email'], FILTER_VALIDATE_EMAIL) === false
            || mb_strlen($fields['phone']) > 25
            || mb_strlen($fields['address']) > 255
        ) {
            $this->showUpdateError('Vérifie les renseignements saisis.');
            return;
        }

        // Les champs facultatifs peuvent être vides, mais pas malformés.
        if ((isset($data['phone']) && !is_string($data['phone']))
            || (isset($data['postal_code']) && !is_string($data['postal_code']))
        ) {
            $this->showUpdateError('Vérifie le téléphone et le code postal.');
            return;
        }
        $phone = $fields['phone'];
        if ($phone !== '' && !preg_match('/\A(?:[0-9]{10}|\([0-9]{3}\) [0-9]{3}-[0-9]{4})\z/', $phone)) {
            $this->showUpdateError('Entre un numéro de téléphone de 10 chiffres.');
            return;
        }
        if ($phone !== '') {
            $digits = preg_replace('/[^0-9]/', '', $phone);
            $fields['phone'] = '(' . substr($digits, 0, 3) . ') ' . substr($digits, 3, 3) . '-' . substr($digits, 6);
        }
        $postalCode = strtoupper(str_replace(' ', '', $fields['postal_code']));

        if ($postalCode !== '' && !preg_match('/\A[ABCEGHJKLMNPRSTVWXYZ][0-9][ABCEGHJKLMNPRSTVWXYZ][0-9][ABCEGHJKLMNPRSTVWXYZ][0-9]\z/', $postalCode)) {
            $this->showUpdateError('Entre un code postal au format A1A 1A1.');
            return;
        }

        $provinceValue = $data['province_id'] ?? '';
        $cityValue = $data['city_id'] ?? '';
        $cityId = null;

        if ($provinceValue !== '' || $cityValue !== '') {
            $provinceId = Validator::positiveInt($provinceValue);
            $cityId = Validator::positiveInt($cityValue);
            $city = $cityId === null ? false : (new City())->selectId($cityId);

            if ($provinceId === null || !$city || (int) $city['province_id'] !== $provinceId) {
                $this->showUpdateError('Choisis une ville qui correspond à la province.');
                return;
            }
        }
        $fields['phone'] = $fields['phone'] === '' ? null : $fields['phone'];
        $fields['address'] = $fields['address'] === '' ? null : $fields['address'];
        $fields['city_id'] = $cityId;
        $fields['postal_code'] = $postalCode === ''
            ? null
            : substr($postalCode, 0, 3) . ' ' . substr($postalCode, 3);

        try {
            $updated = $user->updateProfile($userId, $fields);
        } catch (\PDOException $exception) {
            if ((int) ($exception->errorInfo[1] ?? 0) !== 1062) {
                throw $exception;
            }

            $this->showUpdateError('Ce courriel est déjà utilisé.');
            return;
        }

        if (!$updated) {
            unset($_SESSION['user_id']);
            View::redirect('se-connecter');
            return;
        }

        View::notify('Profil enregistré.');
        View::redirect('mon-profil');
    }

    private function showUpdateError(string $message): void
    {
        http_response_code(422);
        $this->renderProfile('profile-edit', ['profileError' => $message]);
    }
    public function updatePassword(array $data = []): void
    {
        if (!SecureTransport::allowed()) {
            http_response_code(403);
            View::render('error', ['status' => 403]);
            return;
        }
        $userId = $_SESSION['user_id'] ?? null;

        if (!is_int($userId) || $userId < 1) {
            View::redirect('se-connecter');
            return;
        }

        if (!Csrf::verify($data['csrf_token'] ?? null)) {
            http_response_code(403);
            View::render('error', ['status' => 403]);
            return;
        }

        $currentPassword = $data['current_password'] ?? null;
        $newPassword = $data['new_password'] ?? null;
        $confirmation = $data['password_confirmation'] ?? null;

        if (!is_string($currentPassword) || $currentPassword === '') {
            $this->showPasswordError('Entre ton mot de passe actuel.');
            return;
        }

        if (!PasswordPolicy::valid($newPassword)) {
            $this->showPasswordError('Respecte tous les critères du nouveau mot de passe et choisis un mot de passe de longueur acceptable.');
            return;
        }

        if ($newPassword !== $confirmation) {
            $this->showPasswordError('Les deux nouveaux mots de passe doivent être identiques.');
            return;
        }

        if (!(new User())->changePassword($userId, $currentPassword, $newPassword)) {
            $this->showPasswordError(
                'Le changement a échoué. Vérifie ton mot de passe actuel et réessaie.'
            );
            return;
        }

        $_SESSION['profile_password_updated'] = true;
        View::redirect('mon-profil/modifier');
    }

    private function showPasswordError(string $message): void
    {
        http_response_code(422);
        $this->renderProfile('profile-edit', ['passwordError' => $message]);
    }
    public function delete(array $data = []): void
    {
        if (!SecureTransport::allowed()) {
            http_response_code(403);
            View::render('error', ['status' => 403]);
            return;
        }
        $userId = $_SESSION['user_id'] ?? null;

        if (!is_int($userId) || $userId < 1) {
            View::redirect('se-connecter');
            return;
        }

        if (!Csrf::verify($data['csrf_token'] ?? null)) {
            http_response_code(403);
            View::render('error', ['status' => 403]);
            return;
        }

        $password = $data['current_password'] ?? null;

        try {
            $deleted = is_string($password) && $password !== ''
                && (new User())->deleteCustomerAccount($userId, $password);
        } catch (\DomainException $exception) {
            http_response_code(409);
            $this->renderProfile('profile-edit', [
                'deleteError' => $exception->getMessage(),
            ]);
            return;
        }

        if (!$deleted) {
            http_response_code(422);
            $this->renderProfile('profile-edit', [
                'deleteError' => 'Impossible de supprimer le compte. Vérifie ton mot de passe actuel.',
            ]);
            return;
        }

        (new AuthController())->logout($data);
    }

    public function updateAvatar(array $data = []): void
    {
        $userId = $_SESSION['user_id'] ?? null;

        if (!is_int($userId) || $userId < 1) {
            View::redirect('se-connecter');
            return;
        }

        // Si PHP refuse un corps trop volumineux, POST et FILES sont vides.
        if ($data === [] && $_FILES === [] && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
            http_response_code(400);
            $this->renderProfile('profile-edit', [
                'avatarError' => 'Envoi vide ou trop volumineux. Choisis une photo de 2 Mo maximum.',
            ]);
            return;
        }

        if (!Csrf::verify($data['csrf_token'] ?? null)) {
            http_response_code(403);
            View::render('error', ['status' => 403]);
            return;
        }

        $user = new User();
        $profile = $user->findProfileByUserId($userId);

        if ($profile === null) {
            unset($_SESSION['user_id']);
            View::redirect('se-connecter');
            return;
        }

        $file = $_FILES['avatar'] ?? [];

        try {
            $url = AvatarUpload::store(is_array($file) ? $file : []);
        } catch (\DomainException $exception) {
            http_response_code(422);
            $this->renderProfile('profile-edit', ['avatarError' => $exception->getMessage()]);
            return;
        } catch (\RuntimeException $exception) {
            error_log('Avatar : ' . $exception->getMessage());
            http_response_code(503);
            $this->renderProfile('profile-edit', [
                'avatarError' => "L'enregistrement de la photo est temporairement indisponible. Réessaie plus tard.",
            ]);
            return;
        }

        try {
            $updated = $user->updateAvatar($userId, $url, $profile['avatar_url']);
        } catch (\Throwable $exception) {
            AvatarUpload::remove($url);
            throw $exception;
        }

        if (!$updated) {
            AvatarUpload::remove($url);
            http_response_code(409);
            $this->renderProfile('profile-edit', [
                'avatarError' => 'Le profil a changé. Sélectionne ta photo de nouveau.',
            ]);
            return;
        }

        AvatarUpload::remove($profile['avatar_url']);
        $_SESSION['profile_avatar_updated'] = true;
        View::redirect('mon-profil/modifier#photo');
    }
}