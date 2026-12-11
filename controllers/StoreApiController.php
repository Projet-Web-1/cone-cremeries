<?php

namespace App\Controllers;

use App\Models\Shop;
use InvalidArgumentException;
use Throwable;

class StoreApiController
{
    public function index(array $data = []): void
    {
        // Indiquer le format de la réponse HTTP.
        header('Content-Type: application/json; charset=utf-8');

        try {

            // Créer une instance du modèle Shop.
            $shop = new Shop();

            // Récupérer les crèmeries selon les critères GET.
            header('Cache-Control: private, no-store');
            $shops = $shop->search($data, \App\Providers\Auth::user());

            // Transformer le tableau PHP en JSON.
            $json = json_encode(
                ['shops' => $shops],
                JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
            );

            // Indiquer que la recherche a réussi.
            http_response_code(200);

            // Envoyer les données au navigateur.
            echo $json;
        } catch (InvalidArgumentException $e) {

            // Les paramètres envoyés sont invalides.
            http_response_code(400);

            echo json_encode([
                'error' => $e->getMessage()
            ], JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) {

            // Enregistrer l'erreur technique côté serveur.
            error_log($e->getMessage());

            // Indiquer une erreur interne.
            http_response_code(500);

            // Retourner un message sans information sensible.
            echo json_encode([
                'error' => 'Impossible de récupérer les crèmeries.'
            ], JSON_UNESCAPED_UNICODE);
        }
    }
}
