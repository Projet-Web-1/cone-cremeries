<?php

namespace App\Models;

use InvalidArgumentException;
use PDO;
use RuntimeException;

abstract class CRUD extends PDO
{
    protected string $table;
    protected string $primaryKey = 'id';
    protected array $fillable = [];
    final public function __construct()
    {
        $configPath = __DIR__ . '/../config.local.php';

        if (!is_file($configPath)) {
            throw new RuntimeException('Le fichier config.local.php est manquant.');
        }

        $config = require $configPath;

        parent::__construct(
            $config['dsn'],
            $config['username'],
            $config['password'],
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );
    }

    final public function select(?string $field = null, string $order = 'ASC'): array
    {
        $field = $field ?? $this->primaryKey;
        $order = strtoupper(trim($order));

        if (!in_array($order, ['ASC', 'DESC'], true)) {
            throw new InvalidArgumentException('Ordre de tri invalide.');
        }

        $table = $this->identifier($this->table);
        $column = $this->column($field);

        $stmt = $this->prepare("SELECT * FROM $table ORDER BY $column $order");
        $stmt->execute();

        return $stmt->fetchAll();
    }

    final public function selectId(int|string $value): array|false
    {
        return $this->findOne($this->primaryKey, $value);
    }

    final public function insert(array $data): string|false
    {
        $data = $this->fillableData($data);

        if ($data === []) {
            return false;
        }

        $table = $this->identifier($this->table);
        $columns = implode(', ', array_map([$this, 'identifier'], array_keys($data)));
        $placeholders = implode(', ', array_fill(0, count($data), '?'));

        $stmt = $this->prepare("INSERT INTO $table ($columns) VALUES ($placeholders)");
        $stmt->execute(array_values($data));

        return $this->lastInsertId();
    }

    final public function update(array $data, int|string $id): bool
    {
        $data = $this->fillableData($data);
        unset($data[$this->primaryKey]);

        if ($data === []) {
            return false;
        }

        $table = $this->identifier($this->table);
        $primaryKey = $this->identifier($this->primaryKey);
        $assignments = array_map(
            fn(string $field): string => $this->identifier($field) . ' = ?',
            array_keys($data)
        );
        $set = implode(', ', $assignments);

        $stmt = $this->prepare("UPDATE $table SET $set WHERE $primaryKey = ?");

        return $stmt->execute([...array_values($data), $id]);
    }

    final public function delete(int|string $value): bool
    {
        $table = $this->identifier($this->table);
        $primaryKey = $this->identifier($this->primaryKey);

        $stmt = $this->prepare("DELETE FROM $table WHERE $primaryKey = ?");

        return $stmt->execute([$value]);
    }

    final public function unique(string $field, string $value): array|false
    {
        return $this->findOne($field, $value);
    }

    private function findOne(string $field, int|string $value): array|false
    {
        $table = $this->identifier($this->table);
        $column = $this->column($field);

        $stmt = $this->prepare("SELECT * FROM $table WHERE $column = ? LIMIT 1");
        $stmt->execute([$value]);

        return $stmt->fetch();
    }

    private function fillableData(array $data): array
    {
        return array_intersect_key($data, array_flip($this->fillable));
    }

    private function column(string $field): string
    {
        if ($field !== $this->primaryKey && !in_array($field, $this->fillable, true)) {
            throw new InvalidArgumentException('Colonne non autorisée.');
        }

        return $this->identifier($field);
    }

    private function identifier(string $name): string
    {
        if (preg_match('/\A[a-zA-Z_][a-zA-Z0-9_]*\z/', $name) !== 1) {
            throw new InvalidArgumentException('Identifiant SQL invalide.');
        }

        return "`$name`";
    }
}
