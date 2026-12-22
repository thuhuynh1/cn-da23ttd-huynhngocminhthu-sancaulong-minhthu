<?php

namespace App\Services;

use CodeIgniter\HTTP\Files\UploadedFile;
use RuntimeException;

class ImageUploadService
{
    private const MAX_SIZE = 2 * 1024 * 1024;

    private const MIME_EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    public function upload(?UploadedFile $file, string $directory): ?string
    {
        if ($file === null || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        if (! in_array($directory, ['courts', 'services'], true)) {
            throw new \InvalidArgumentException('Thư mục ảnh không hợp lệ.');
        }

        if ($file->getError() !== UPLOAD_ERR_OK || ! $file->isValid() || $file->hasMoved()) {
            throw new RuntimeException('Không thể nhận tệp ảnh tải lên.');
        }

        $temporaryPath = $file->getTempName();
        if (! is_file($temporaryPath) || ! is_uploaded_file($temporaryPath)) {
            throw new RuntimeException('Tệp tải lên không hợp lệ.');
        }

        $size = filesize($temporaryPath);
        if ($size === false || $size > self::MAX_SIZE) {
            throw new RuntimeException('Ảnh không được vượt quá 2 MB.');
        }

        $extension = strtolower($file->getClientExtension());
        $extensionMimes = [
            'jpg'  => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png'  => 'image/png',
            'webp' => 'image/webp',
        ];
        if (! isset($extensionMimes[$extension])) {
            throw new RuntimeException('Chỉ chấp nhận ảnh JPG, JPEG, PNG hoặc WebP.');
        }

        $mimeType = (new \finfo(FILEINFO_MIME_TYPE))->file($temporaryPath);
        if ($mimeType === false || ($extensionMimes[$extension] ?? null) !== $mimeType) {
            throw new RuntimeException('Nội dung tệp không khớp với định dạng ảnh được hỗ trợ.');
        }

        $targetDirectory = rtrim(FCPATH, '\\/') . DIRECTORY_SEPARATOR
            . 'uploads' . DIRECTORY_SEPARATOR . $directory . DIRECTORY_SEPARATOR;
        if (! is_dir($targetDirectory) && ! mkdir($targetDirectory, 0755, true) && ! is_dir($targetDirectory)) {
            throw new RuntimeException('Không thể tạo thư mục lưu ảnh.');
        }

        $fileName = bin2hex(random_bytes(16)) . '.' . self::MIME_EXTENSIONS[$mimeType];
        if (! $file->move($targetDirectory, $fileName)) {
            throw new RuntimeException('Không thể lưu ảnh tải lên.');
        }

        return 'uploads/' . $directory . '/' . $fileName;
    }

    public function deleteManaged(?string $imageUrl, string $directory): void
    {
        if ($imageUrl === null || $imageUrl === '' || ! in_array($directory, ['courts', 'services'], true)) {
            return;
        }

        $imageUrl = '/' . ltrim($imageUrl, '/');
        $isExpectedDirectory = str_starts_with($imageUrl, '/uploads/' . $directory . '/');
        $isLegacyRootFile = preg_match('#^/uploads/[^/]+$#', $imageUrl) === 1;
        if ((! $isExpectedDirectory && ! $isLegacyRootFile)
            || str_contains($imageUrl, '\\')
            || str_contains($imageUrl, '..')) {
            return;
        }

        $uploadsRoot = realpath(FCPATH . 'uploads');
        $filePath = realpath(FCPATH . ltrim($imageUrl, '/'));
        if ($uploadsRoot === false || $filePath === false || ! is_file($filePath)) {
            return;
        }

        $rootPrefix = rtrim($uploadsRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        if (! str_starts_with(strtolower($filePath), strtolower($rootPrefix))) {
            return;
        }

        if (! unlink($filePath)) {
            throw new RuntimeException('Không thể xóa ảnh cũ trong thư mục tải lên.');
        }
    }
}
