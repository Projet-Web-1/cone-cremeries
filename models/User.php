<?php

namespace App\Models;

use PDO;

class User extends CRUD
{
    protected string $table = 'users';

    /**
     * Recherche un compte actif par courriel pour la connexion.
     *
     * @param string $email Courriel du compte à rechercher.
     * @return array{id: int|string, password_hash: string}|null Identifiant et hachage du mot de passe ou null.
     * @throws \PDOException Si la recherche échoue en base de données.
     */
    public function findActiveByEmail(string $email): ?array
    {
        $sql = "
            SELECT id, password_hash, role
            FROM users
            WHERE email = :email
              AND status = 'active'
        ";

        $statement = $this->prepare($sql);
        $statement->execute(['email' => $email]);

        $user = $statement->fetch(PDO::FETCH_ASSOC);

        return $user === false ? null : $user;
    }

    /**
     * Crée un compte client et son profil dans une même transaction.
     *
     * @param string $firstName Prénom du client.
     * @param string $lastName Nom de famille du client.
     * @param string $email Courriel normalisé du compte.
     * @param string $passwordHash Hachage du mot de passe produit par password_hash().
     * @return int Identifiant du compte créé dans la table users.
     * @throws \PDOException Si une opération en base de données échoue.
     */
    public function createCustomer(
        string $firstName,
        string $lastName,
        string $email,
        string $passwordHash
    ): int {
        $this->beginTransaction();

        try {
            $account = $this->prepare(
                'INSERT INTO users (first_name, last_name, email, password_hash)
             VALUES (:first_name, :last_name, :email, :password_hash)'
            );

            $account->execute([
                'first_name' => $firstName,
                'last_name' => $lastName,
                'email' => $email,
                'password_hash' => $passwordHash,
            ]);

            $userId = (int) $this->lastInsertId();

            $profile = $this->prepare(
                'INSERT INTO customer_profiles (user_id) VALUES (:user_id)'
            );

            $profile->execute(['user_id' => $userId]);

            $this->commit();

            return $userId;
        } catch (\Throwable $exception) {
            if ($this->inTransaction()) {
                $this->rollBack();
            }

            throw $exception;
        }
    }
    /**
     * Charge les informations de profil d'un compte actif.
     *
     * @param int $userId Identifiant du compte tiré de la session.
     * @return array<string, mixed>|null Données du profil, ou null si le compte est introuvable.
     */
    public function findProfileByUserId(int $userId): ?array
    {
        $sql = "
        SELECT
            u.id,
            u.role,
            u.first_name,
            u.last_name,
            u.email,
            u.avatar_url,
            cp.phone,
            cp.address,
            cp.postal_code,
            cp.city_id,
            c.name AS city_name,
            p.id AS province_id,
            p.name AS province_name
        FROM users AS u
        LEFT JOIN customer_profiles AS cp ON cp.user_id = u.id
        LEFT JOIN cities AS c ON c.id = cp.city_id
        LEFT JOIN provinces AS p ON p.id = c.province_id
        WHERE u.id = :user_id
          AND u.status = 'active'
    ";

        $statement = $this->prepare($sql);
        $statement->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $statement->execute();

        $profile = $statement->fetch(PDO::FETCH_ASSOC);

        return $profile === false ? null : $profile;
    }

    /**
     * Enregistre les informations personnelles d'un compte actif.
     *
     * @param int $userId Identifiant du compte connecté.
     * @param array{
     *     first_name: string,
     *     last_name: string,
     *     email: string,
     *     phone: ?string,
     *     address: ?string,
     *     city_id: ?int,
     *     postal_code: ?string
     * } $data Données validées par le contrôleur.
     * @return bool True si le profil est enregistré, false si le compte est introuvable ou inactif.
     * @throws \PDOException Si une opération en base de données échoue.
     */
    public function updateProfile(int $userId, array $data): bool
    {
        $this->beginTransaction();

        try {
            $account = $this->prepare(
                "SELECT id FROM users WHERE id = ? AND status = 'active' FOR UPDATE"
            );
            $account->execute([$userId]);

            if ($account->fetchColumn() === false) {
                $this->rollBack();
                return false;
            }

            $user = $this->prepare(
                'UPDATE users SET first_name = ?, last_name = ?, email = ? WHERE id = ?'
            );
            $user->execute([
                $data['first_name'],
                $data['last_name'],
                $data['email'],
                $userId,
            ]);

            $contact = [
                $data['phone'],
                $data['address'],
                $data['city_id'],
                $data['postal_code'],
            ];

            $profile = $this->prepare(
                'INSERT INTO customer_profiles (user_id, phone, address, city_id, postal_code)
             VALUES (?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE phone = ?, address = ?, city_id = ?, postal_code = ?'
            );
            $profile->execute([$userId, ...$contact, ...$contact]);

            $this->commit();

            return true;
        } catch (\Throwable $exception) {
            if ($this->inTransaction()) {
                $this->rollBack();
            }

            throw $exception;
        }
    }
    /**
     * Modifie le mot de passe d'un compte actif après vérification du mot de passe actuel.
     *
     * @param int $userId Identifiant du compte connecté.
     * @param string $currentPassword Mot de passe actuel saisi.
     * @param string $newPassword Nouveau mot de passe validé par le contrôleur.
     * @return bool True si le mot de passe a été modifié, false si la vérification échoue
     *     ou si le compte a changé depuis la lecture.
     * @throws \PDOException Si une opération en base de données échoue.
     */
    public function changePassword(
        int $userId,
        string $currentPassword,
        string $newPassword
    ): bool {
        $account = $this->prepare(
            "SELECT password_hash FROM users WHERE id = :id AND status = 'active'"
        );
        $account->execute(['id' => $userId]);

        $currentHash = $account->fetchColumn();

        if (!is_string($currentHash) || !password_verify($currentPassword, $currentHash)) {
            return false;
        }

        $update = $this->prepare(
            "UPDATE users
         SET password_hash = :new_hash
         WHERE id = :id
           AND status = 'active'
           AND CAST(password_hash AS BINARY) = :current_hash"
        );
        $update->execute([
            'new_hash' => password_hash($newPassword, PASSWORD_BCRYPT),
            'id' => $userId,
            'current_hash' => $currentHash,
        ]);

        return $update->rowCount() === 1;
    }
    /**
     * Supprime un compte client actif après vérification du mot de passe.
     *
     * @return bool True si le compte est supprimé, false si la vérification échoue.
     * @throws \DomainException Si une commande en cours ou un paiement en attente bloque la suppression.
     * @throws \PDOException Si une opération en base de données échoue.
     */
    public function deleteCustomerAccount(int $userId, string $currentPassword): bool
    {
        $this->beginTransaction();

        try {
            $account = $this->prepare(
                "SELECT password_hash
             FROM users
             WHERE id = :id AND role = 'customer' AND status = 'active'
             FOR UPDATE"
            );
            $account->execute(['id' => $userId]);

            $hash = $account->fetchColumn();

            if (!is_string($hash) || !password_verify($currentPassword, $hash)) {
                $this->rollBack();
                return false;
            }

            $orders = $this->prepare(
                "SELECT id
             FROM orders
             WHERE user_id = :id
               AND (
                   status IN ('pending', 'confirmed', 'preparing', 'ready')
                   OR (status = 'completed' AND payment_status = 'unpaid')
               )
             LIMIT 1
             FOR UPDATE"
            );
            $orders->execute(['id' => $userId]);

            if ($orders->fetchColumn() !== false) {
                throw new \DomainException(
                    'Une commande en cours ou un paiement en attente bloque la suppression du compte.'
                );
            }

            $delete = $this->prepare('DELETE FROM users WHERE id = :id');
            $delete->execute(['id' => $userId]);

            $this->commit();
            return true;
        } catch (\Throwable $exception) {
            if ($this->inTransaction()) {
                $this->rollBack();
            }

            throw $exception;
        }
    }
    public function updateAvatar(int $userId, string $url, ?string $previousUrl): bool
    {
        $statement = $this->prepare(
            "UPDATE users
         SET avatar_url = :url
         WHERE id = :id AND status = 'active'
           AND avatar_url <=> :previous_url"
        );

        $statement->bindValue(':url', $url);
        $statement->bindValue(':id', $userId, PDO::PARAM_INT);
        $statement->bindValue(
            ':previous_url',
            $previousUrl,
            $previousUrl === null ? PDO::PARAM_NULL : PDO::PARAM_STR
        );
        $statement->execute();

        return $statement->rowCount() === 1;
    }
    public function listForAdmin(): array
    {
        $statement = $this->query(
            'SELECT id, first_name, last_name, email, role, status
         FROM users
         ORDER BY last_name, first_name, id'
        );

        return $statement->fetchAll(\PDO::FETCH_ASSOC);
    }
    public function updateAccessForAdmin(
        int $adminId,
        int $userId,
        string $role,
        string $status
    ): void {
        $statement = $this->prepare(
            "UPDATE users AS managed
         JOIN users AS actor ON actor.id = :admin_id
                           AND actor.role = 'admin'
                           AND actor.status = 'active'
         SET managed.role = :role,
             managed.status = :status,
             managed.deactivated_at = CASE
                 WHEN :date_status = 'active' THEN NULL
                 ELSE COALESCE(managed.deactivated_at, CURRENT_TIMESTAMP)
             END
         WHERE managed.id = :user_id AND managed.id <> actor.id"
        );

        $statement->execute([
            'admin_id' => $adminId,
            'user_id' => $userId,
            'role' => $role,
            'status' => $status,
            'date_status' => $status,
        ]);
    }
    public function findForLogin(string $email): ?array
    {
        $statement = $this->prepare(
            'SELECT id, password_hash, role, status
         FROM users
         WHERE email = :email'
        );

        $statement->execute(['email' => $email]);
        $user = $statement->fetch(\PDO::FETCH_ASSOC);

        return $user === false ? null : $user;
    }
    public function resetPasswordForAdmin(
        int $adminId,
        int $userId,
        string $adminPassword,
        string $newPassword
    ): bool {
        $admin = $this->prepare(
            "SELECT password_hash
         FROM users
         WHERE id = :admin_id AND role = 'admin' AND status = 'active'"
        );
        $admin->execute(['admin_id' => $adminId]);
        $adminHash = $admin->fetchColumn();

        if (!is_string($adminHash) || !password_verify($adminPassword, $adminHash)) {
            return false;
        }

        $statement = $this->prepare(
            "UPDATE users AS managed
         JOIN users AS actor ON actor.id = :admin_id
         SET managed.password_hash = :new_hash
         WHERE managed.id = :user_id
           AND actor.role = 'admin'
           AND actor.status = 'active'
           AND CAST(actor.password_hash AS BINARY) = :admin_hash"
        );
        $statement->execute([
            'admin_id' => $adminId,
            'user_id' => $userId,
            'admin_hash' => $adminHash,
            'new_hash' => password_hash($newPassword, PASSWORD_BCRYPT),
        ]);

        return $statement->rowCount() === 1;
    }
}
