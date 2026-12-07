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
            SELECT id, password_hash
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
}
