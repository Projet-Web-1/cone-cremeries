<?php

namespace App\Controllers;

use App\Models\User;

use App\Providers\Csrf;
use App\Providers\Auth;
use App\Providers\PasswordPolicy;
use App\Providers\SecureTransport;

use App\Providers\View;

class AuthController
{
    /**
     * Affiche le formulaire de connexion pour GET /se-connecter.
     *
     * Transmet à la vue le jeton CSRF de la session.
     *
     * @return void
     */
    public function showLogin(): void
    {
        View::render('login', ['csrfToken' => Csrf::token()]);
    }

    /**
     * Affiche le formulaire d'inscription pour GET /creer-un-compte.
     *
     * Transmet à la vue le jeton CSRF de la session.
     *
     * @return void
     */
    public function showRegister(): void
    {
        View::render('register', ['csrfToken' => Csrf::token()]);
    }

    /**
     * Traite la connexion pour POST /se-connecter.
     *
     * Vérifie le jeton CSRF et les identifiants du compte actif.
     *
     * @param array<string, mixed> $data Données transmises par le routeur
     * @return void
     * @throws \PDOException Si la recherche du compte échoue en base de données.
     * @throws \RuntimeException Si l'identifiant de session ne peut pas être renouvelé.
     */
    public function login(array $data = []): void
    {
        if (!SecureTransport::allowed()) {
            http_response_code(403);
            View::render('error', ['status' => 403, 'message' => 'HTTPS requis pour les identifiants.']);
            return;
        }
        if (!Csrf::verify($data['csrf_token'] ?? null)) {
            http_response_code(403);
            View::render('error', ['status' => 403]);
            return;
        }

        if (Auth::user() !== null) {
            View::redirect('');
            return;
        }

        $email = is_string($data['email'] ?? null)
            ? trim($data['email'])
            : '';
        $password = $data['password'] ?? null;

        $user = filter_var($email, FILTER_VALIDATE_EMAIL) !== false
            ? (new User())->findForLogin($email)
            : null;

        if (
            $user === null || !is_string($password)
            || !password_verify($password, $user['password_hash'])
        ) {
            http_response_code(422);
            View::render('login', [
                'csrfToken' => Csrf::token(),
                'loginError' => 'Courriel ou mot de passe invalide.',
            ]);
            return;
        }
        if ($user['status'] !== 'active') {
            $message = match ($user['status']) {
                'inactive' => 'Ton compte a été désactivé. Contacte un administrateur pour demander sa réactivation.',
                'suspended' => "Ton compte est suspendu. Si tu crois qu'il s'agit d'une erreur, contacte un administrateur.",
                default => 'Courriel ou mot de passe invalide.',
            };

            http_response_code(422);
            View::render('login', [
                'csrfToken' => Csrf::token(),
                'loginError' => $message,
            ]);
            return;
        }
        if (!session_regenerate_id(true)) {
            throw new \RuntimeException('Impossible de renouveler la session.');
        }

        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['user_role'] = $user['role'];
        unset($_SESSION['csrf_token']);

        View::notify('Connexion réussie.');
        View::redirect('');
    }

    /**
     * Traite la déconnexion pour POST /se-deconnecter.
     *
     * Vérifie le jeton CSRF, détruit la session et expire son cookie.
     *
     * @param array<string, mixed> $data Données transmises par le routeur
     * @return void
     * @throws \RuntimeException Si la session ne peut pas être détruite.
     */
    public function logout(array $data = []): void
    {
        if (!Csrf::verify($data['csrf_token'] ?? null)) {
            http_response_code(403);
            View::render('error', ['status' => 403]);
            return;
        }

        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $cookie = session_get_cookie_params();

            setcookie(session_name(), '', [
                'expires' => time() - 3600,
                'path' => $cookie['path'],
                'domain' => $cookie['domain'],
                'secure' => $cookie['secure'],
                'httponly' => $cookie['httponly'],
            ]);
        }

        if (!session_destroy()) {
            throw new \RuntimeException('Impossible de terminer la session.');
        }

        View::redirect('');
    }

    /**
     * Traite l'inscription pour POST /creer-un-compte.
     *
     * @param array<string, mixed> $data Données transmises par le routeur.
     * @return void
     * @throws \PDOException Si une erreur de base de données autre qu'un doublon survient.
     */
    public function register(array $data = []): void
    {
        if (!SecureTransport::allowed()) {
            http_response_code(403);
            View::render('error', ['status' => 403, 'message' => 'HTTPS requis pour les identifiants.']);
            return;
        }
        if (!Csrf::verify($data['csrf_token'] ?? null)) {
            http_response_code(403);
            View::render('error', ['status' => 403]);
            return;
        }

        $firstName = is_string($data['first_name'] ?? null)
            ? trim($data['first_name'])
            : '';
        $lastName = is_string($data['last_name'] ?? null)
            ? trim($data['last_name'])
            : '';
        $email = is_string($data['email'] ?? null)
            ? strtolower(trim($data['email']))
            : '';
        $password = $data['password_hash'] ?? null;
        $confirmation = $data['password_confirmation'] ?? null;

        if (
            $firstName === '' || mb_strlen($firstName) > 100
            || $lastName === '' || mb_strlen($lastName) > 100
            || strlen($email) > 255
            || filter_var($email, FILTER_VALIDATE_EMAIL) === false
        ) {
            $this->showRegistrationError('Vérifie ton prénom, ton nom et ton courriel.');
            return;
        }

        if (!PasswordPolicy::valid($password)) {
            $this->showRegistrationError(
                !PasswordPolicy::criteria($password)['maxBytes']
                    ? 'Mot de passe trop long ou invalide. Choisis un mot de passe plus court.'
                    : 'Respecte les critères du mot de passe.'
            );
            return;
        }

        if ($password !== $confirmation) {
            $this->showRegistrationError('Les deux mots de passe doivent être identiques.');
            return;
        }

        try {
            (new User())->createCustomer(
                $firstName,
                $lastName,
                $email,
                password_hash($password, PASSWORD_BCRYPT)
            );
        } catch (\PDOException $exception) {
            if ((int) ($exception->errorInfo[1] ?? 0) !== 1062) {
                throw $exception;
            }

            $this->showRegistrationError('Impossible de créer un compte avec ce courriel.');
            return;
        }

        View::notify('Compte créé. Tu peux te connecter.');
        View::redirect('se-connecter');
    }

    /**
     * Réaffiche le formulaire d'inscription avec un message d'erreur et le statut HTTP 422.
     *
     * @param string $message Message à afficher dans le formulaire.
     * @return void
     */
    private function showRegistrationError(string $message): void
    {
        http_response_code(422);
        View::render('register', [
            'csrfToken' => Csrf::token(),
            'registerError' => $message,
        ]);
    }
}
