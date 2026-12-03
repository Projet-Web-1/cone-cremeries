<?php

namespace App\Controllers;

use App\Models\City;
use App\Models\Province;
use Throwable;

class CityController
{
    public function index(array $data = []): void
    {
        header('Content-Type: application/json; charset=utf-8');

        // Valider l'identifiant reçu.
        $provinceId = filter_var(
            $data['province_id'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        if ($provinceId === false) {
            http_response_code(400);

            echo json_encode([
                'error' => 'Identifiant de province invalide.'
            ], JSON_UNESCAPED_UNICODE);

            return;
        }

        try {
            // Vérifier que la province existe.
            $province = new Province();

            if (!$province->selectId($provinceId)) {
                http_response_code(404);

                echo json_encode([
                    'error' => 'Province introuvable.'
                ], JSON_UNESCAPED_UNICODE);

                return;
            }

            // Récupérer les villes.
            $city = new City();

            $cities = $city->selectByProvince($provinceId);

            http_response_code(200);

            echo json_encode(
                $cities,
                JSON_UNESCAPED_UNICODE
            );
        } catch (Throwable $e) {
            error_log($e->getMessage());

            http_response_code(500);

            echo json_encode([
                'error' => 'Impossible de récupérer les villes.'
            ], JSON_UNESCAPED_UNICODE);
        }
    }
}
