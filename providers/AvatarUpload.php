<?php

namespace App\Providers;

final class AvatarUpload
{
    private const PUBLIC_PATH = '/uploads/avatars/';

    public static function store(array $file): string
    {
        $path = $file['tmp_name'] ?? null;

        $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        if (in_array($error, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
            throw new \DomainException('La photo doit faire au maximum 2 Mo.');
        }
        if ($error !== UPLOAD_ERR_OK || !is_string($path) || !is_uploaded_file($path)) {
            throw new \DomainException('Choisis une photo valide à téléverser.');
        }

        if (!extension_loaded('gd') || !function_exists('imagecreatefromstring')
            || !function_exists('imagepng') || !class_exists('finfo')) {
            throw new \RuntimeException('Les extensions PHP GD et Fileinfo sont nécessaires pour les avatars.');
        }

        $size = filesize($path);

        if ($size === false || $size === 0 || $size > 2 * 1024 * 1024) {
            throw new \DomainException('La photo doit faire au maximum 2 Mo.');
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path);
        $dimensions = @getimagesize($path);

        if (
            !in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)
            || $dimensions === false || $dimensions['mime'] !== $mime
        ) {
            throw new \DomainException('Choisis une image JPEG, PNG ou WebP valide.');
        }

        if ($dimensions[0] > 2048 || $dimensions[1] > 2048) {
            throw new \DomainException('La photo doit mesurer au maximum 2 048 x 2 048 pixels.');
        }

        $contents = file_get_contents($path);
        $image = $contents === false ? false : @imagecreatefromstring($contents);

        if ($image === false) {
            throw new \DomainException('Cette photo ne peut pas être lue.');
        }

        $directory = dirname(__DIR__) . '/public' . self::PUBLIC_PATH;

        if (!is_dir($directory) && !@mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw new \RuntimeException('Impossible de créer le dossier des avatars.');
        }

        if (!is_writable($directory)) {
            throw new \RuntimeException("Le dossier des avatars n'est pas accessible en écriture.");
        }

        $filename = bin2hex(random_bytes(16)) . '.png';
        $url = rtrim(ASSET, '/') . self::PUBLIC_PATH . $filename;

        imagealphablending($image, false);
        imagesavealpha($image, true);

        if (!imagepng($image, $directory . $filename)) {
            self::remove($url);
            throw new \RuntimeException("Impossible d'enregistrer la photo.");
        }

        return $url;
    }

    public static function remove(?string $url): void
    {
        $prefix = rtrim(ASSET, '/') . self::PUBLIC_PATH;

        if ($url === null || !str_starts_with($url, $prefix)) {
            return;
        }

        $filename = substr($url, strlen($prefix));

        if (preg_match('/\A[a-f0-9]{32}\.png\z/', $filename)) {
            $path = dirname(__DIR__) . '/public' . self::PUBLIC_PATH . $filename;

            if (is_file($path)) {
                unlink($path);
            }
        }
    }
}
