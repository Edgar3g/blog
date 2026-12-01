<?php

declare(strict_types=1);

namespace App\Service;

use finfo;
use InvalidArgumentException;

final class MediaUploadService
{
    public const int MAX_BYTES = 5_242_880;

    /** @var array<string, string> */
    private const array ALLOWED_MIME_MAP = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    /** @var list<string> */
    private const array ALLOWED_DIRECTORIES = ['covers', 'avatars'];

    public function __construct(private readonly string $uploadsBaseDir)
    {
    }

    /**
     * @param array<string, mixed>|null $file
     */
    public function hasUpload(?array $file): bool
    {
        return is_array($file)
            && isset($file['error'])
            && is_int($file['error'])
            && $file['error'] !== UPLOAD_ERR_NO_FILE;
    }

    /**
     * @param array<string, mixed> $file
     * @return array{path: ?string, errorKey: ?string}
     */
    public function upload(array $file, string $directory = 'covers'): array
    {
        if (!in_array($directory, self::ALLOWED_DIRECTORIES, true)) {
            throw new InvalidArgumentException(sprintf('Unsupported upload directory "%s".', $directory));
        }

        $error = isset($file['error']) && is_int($file['error']) ? $file['error'] : UPLOAD_ERR_NO_FILE;
        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
            return ['path' => null, 'errorKey' => 'admin.upload.too_large'];
        }
        if ($error !== UPLOAD_ERR_OK) {
            return ['path' => null, 'errorKey' => 'admin.upload.failed'];
        }

        $tmpName = $file['tmp_name'] ?? null;
        if (!is_string($tmpName) || $tmpName === '' || !is_uploaded_file($tmpName)) {
            return ['path' => null, 'errorKey' => 'admin.upload.failed'];
        }

        $reportedSize = isset($file['size']) ? (int) $file['size'] : 0;
        $actualSize = @filesize($tmpName);
        if (!is_int($actualSize) || $actualSize <= 0 || $reportedSize <= 0) {
            return ['path' => null, 'errorKey' => 'admin.upload.failed'];
        }
        if ($actualSize > self::MAX_BYTES || $reportedSize > self::MAX_BYTES) {
            return ['path' => null, 'errorKey' => 'admin.upload.too_large'];
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($tmpName);
        if (!is_string($mime) || !array_key_exists($mime, self::ALLOWED_MIME_MAP)) {
            return ['path' => null, 'errorKey' => 'admin.upload.invalid_type'];
        }

        $imageInfo = @getimagesize($tmpName);
        if (
            !is_array($imageInfo)
            || ($imageInfo[0] ?? 0) < 1
            || ($imageInfo[1] ?? 0) < 1
            || ($imageInfo['mime'] ?? '') !== $mime
        ) {
            return ['path' => null, 'errorKey' => 'admin.upload.invalid_type'];
        }

        $extension = self::ALLOWED_MIME_MAP[$mime];
        $filename = bin2hex(random_bytes(16)) . '.' . $extension;
        $baseDir = rtrim($this->uploadsBaseDir, '/\\');
        $targetDir = $baseDir . DIRECTORY_SEPARATOR . $directory;

        if (!is_dir($targetDir) && !@mkdir($targetDir, 0775, true) && !is_dir($targetDir)) {
            return ['path' => null, 'errorKey' => 'admin.upload.failed'];
        }

        $destination = $targetDir . DIRECTORY_SEPARATOR . $filename;
        if (!@move_uploaded_file($tmpName, $destination)) {
            return ['path' => null, 'errorKey' => 'admin.upload.failed'];
        }

        @chmod($destination, 0644);

        return [
            'path' => '/uploads/' . $directory . '/' . $filename,
            'errorKey' => null,
        ];
    }

    public function delete(?string $publicPath): bool
    {
        if ($publicPath === null || $publicPath === '' || str_contains($publicPath, "\0") || str_contains($publicPath, '..')) {
            return false;
        }

        if (!str_starts_with($publicPath, '/uploads/')) {
            return false;
        }

        $relative = substr($publicPath, strlen('/uploads/'));
        if (preg_match('#^(covers|avatars)/[a-zA-Z0-9._-]+$#', $relative) !== 1) {
            return false;
        }

        $realBase = realpath($this->uploadsBaseDir);
        if ($realBase === false) {
            return false;
        }

        $targetPath = $realBase . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
        $realTarget = realpath($targetPath);
        if ($realTarget === false || !str_starts_with($realTarget, $realBase . DIRECTORY_SEPARATOR) || !is_file($realTarget)) {
            return false;
        }

        return @unlink($realTarget);
    }
}
