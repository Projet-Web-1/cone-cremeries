<?php

namespace App\Controllers;

use App\Models\Category;
use App\Providers\Auth;
use App\Providers\Csrf;
use App\Providers\Validator;
use App\Providers\View;
use PDOException;

class AdminCategoryController
{
    public function index(): void
    {
        if (Auth::requireUser(['admin']) !== null) {
            $this->render(new Category());
        }
    }

    public function store(array $data): void
    {
        $this->save(null, $data);
    }

    public function update(string $id, array $data): void
    {
        $this->save($id, $data);
    }

    public function delete(string $id, array $data): void
    {
        if (!$this->canSubmit($data)) {
            return;
        }

        $categories = new Category();
        $categoryId = Validator::positiveInt($id);

        if ($categoryId === null || $categories->selectId($categoryId) === false) {
            http_response_code(404);
            View::render('error', ['status' => 404]);
            return;
        }

        $categories->delete($categoryId);
        $this->redirectWithMessage('Catégorie supprimée.');
    }

    private function save(?string $id, array $data): void
    {
        if (!$this->canSubmit($data)) {
            return;
        }

        $categories = new Category();
        $categoryId = Validator::positiveInt($id);

        if ($id !== null && ($categoryId === null || $categories->selectId($categoryId) === false)) {
            http_response_code(404);
            View::render('error', ['status' => 404]);
            return;
        }

        $name = is_string($data['name'] ?? null) ? trim($data['name']) : '';
        $slug = is_string($data['slug'] ?? null) ? trim($data['slug']) : '';
        $values = ['name' => $name, 'slug' => $slug];

        if ($name === '' || !mb_check_encoding($name, 'UTF-8') || mb_strlen($name, 'UTF-8') > 100) {
            http_response_code(422);
            $this->render($categories, 'Entre un nom de 1 à 100 caractères.', $categoryId, $values);
            return;
        }

        if ($slug === '') {
            $plain = strtr(mb_strtolower($name, 'UTF-8'), ['é'=>'e','è'=>'e','ê'=>'e','ë'=>'e','à'=>'a','â'=>'a','ä'=>'a','ç'=>'c','ô'=>'o','ö'=>'o','ù'=>'u','û'=>'u','ü'=>'u','î'=>'i','ï'=>'i','œ'=>'oe','æ'=>'ae']);
            $ascii = function_exists('iconv') ? iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $plain) : $plain;
            $slug = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($ascii === false ? '' : $ascii)), '-');
            $values['slug'] = $slug;
        }

        if (strlen($slug) > 100 || preg_match('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', $slug) !== 1) {
            http_response_code(422);
            $this->render(
                $categories,
                'Identifiant URL : 1 à 100 caractères, minuscules, chiffres et tirets, comme creme-glacee.',
                $categoryId,
                $values
            );
            return;
        }

        try {
            if ($categoryId === null) {
                $categories->insert($values);
            } else {
                $categories->update($values, $categoryId);
            }
        } catch (PDOException $exception) {
            if ((int) ($exception->errorInfo[1] ?? 0) !== 1062) {
                throw $exception;
            }

            http_response_code(409);
            $this->render($categories, 'Ce nom ou ce slug est déjà utilisé.', $categoryId, $values);
            return;
        }

        $this->redirectWithMessage($categoryId === null ? 'Catégorie ajoutée.' : 'Catégorie modifiée.');
    }

    private function canSubmit(array $data): bool
    {
        if (Auth::requireUser(['admin']) === null) {
            return false;
        }

        if (!Csrf::verify($data['csrf_token'] ?? null)) {
            http_response_code(403);
            View::render('error', ['status' => 403]);
            return false;
        }

        return true;
    }

    private function render(
        Category $categories,
        ?string $error = null,
        ?int $editingId = null,
        array $values = []
    ): void {
        $message = $_SESSION['admin_category_message'] ?? null;
        unset($_SESSION['admin_category_message']);

        View::render('admin-categories', [
            'categories' => $categories->select('name'),
            'csrfToken' => Csrf::token(),
            'error' => $error,
            'editingId' => $editingId,
            'values' => $values,
            'message' => $message,
        ]);
    }

    private function redirectWithMessage(string $message): void
    {
        $_SESSION['admin_category_message'] = $message;
        View::redirect('admin/categories');
    }
}
