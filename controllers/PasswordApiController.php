<?php

namespace App\Controllers;

use App\Providers\Csrf;
use App\Providers\PasswordPolicy;
use App\Providers\SecureTransport;

final class PasswordApiController
{
    public function validate(array $data = []): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        if (!SecureTransport::allowed()) {
            http_response_code(403);
            echo json_encode(['error' => 'HTTPS requis.']);
            return;
        }
        if (!Csrf::verify($data['csrf_token'] ?? null)) {
            http_response_code(403);
            echo json_encode(['error' => 'Jeton CSRF invalide.']);
            return;
        }
        $password = $data['password'] ?? null;
        if (!is_string($password)) {
            http_response_code(400);
            echo json_encode(['error' => 'Mot de passe manquant ou invalide.']);
            return;
        }
        $criteria = PasswordPolicy::criteria($password);
        $valid = PasswordPolicy::valid($password);
        http_response_code($valid ? 200 : 422);
        echo json_encode(['valid' => $valid, 'criteria' => $criteria]);
    }
}
