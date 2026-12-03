<?php

namespace App\Models;

use PDO;

class City extends CRUD
{
    protected $table = 'cities';
    protected $primaryKey = 'id';
    protected $fillable = [
        'province_id',
        'name'
    ];

    public function selectByProvince(int $provinceId): array
    {
        $sql = "SELECT id, name
                FROM cities
                WHERE province_id = :province_id
                ORDER BY name ASC";

        $stmt = $this->prepare($sql);

        $stmt->bindValue(
            ':province_id',
            $provinceId,
            PDO::PARAM_INT
        );

        $stmt->execute();

        return $stmt->fetchAll();
    }
}
