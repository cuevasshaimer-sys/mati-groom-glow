<?php

class UploadService
{
    public static function uploadShopImage(array $file): string
    {
        $uploadDirectory = __DIR__ . '/../../public/uploads/shops/';

        if (!is_dir($uploadDirectory)) {
            if (!mkdir($uploadDirectory, 0755, true) && !is_dir($uploadDirectory)) {
                throw new RuntimeException('Unable to prepare the shop image directory.');
            }
        }

        if (
            !isset($file['error'], $file['tmp_name'], $file['size'])
            || $file['error'] !== UPLOAD_ERR_OK
            || !is_uploaded_file($file['tmp_name'])
        ) {
            throw new RuntimeException('Image upload failed.');
        }

        if ($file['size'] <= 0 || $file['size'] > 5 * 1024 * 1024) {
            throw new RuntimeException('Image must be larger than 0 bytes and no bigger than 5MB.');
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        $image = getimagesize($file['tmp_name']);

        $allowed = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];

        if (!isset($allowed[$mime]) || $image === false) {
            throw new RuntimeException('Only valid JPG, PNG, and WEBP images are allowed.');
        }

        $filename = bin2hex(random_bytes(16))
            . '.' . $allowed[$mime];

        $destination = $uploadDirectory . $filename;

        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            throw new RuntimeException("Unable to save image.");
        }

        return 'uploads/shops/' . $filename;
    }
}
