<?php

declare(strict_types=1);

namespace DermaVault\Content;

use DermaVault\Storage\ObjectStorage;
use DermaVault\Storage\S3ObjectStorage;
use GuzzleHttp\Psr7\Utils;
use InvalidArgumentException;
use RuntimeException;

final class AdminMaterialUpload
{
    public const MAX_MATERIAL_BYTES = 10 * 1024 * 1024;

    /** @var \Closure(string): bool */
    private readonly \Closure $uploadedFileChecker;

    /** @var \Closure(string): string */
    private readonly \Closure $mimeDetector;

    public function __construct(
        private readonly ObjectStorage $storage,
        ?callable $uploadedFileChecker = null,
        ?callable $mimeDetector = null,
    ) {
        $this->uploadedFileChecker = \Closure::fromCallable($uploadedFileChecker ?? 'is_uploaded_file');
        $this->mimeDetector = \Closure::fromCallable($mimeDetector ?? self::detectMimeType(...));
    }

    /**
     * @param array<string, mixed> $file
     * @return null|array{object_key: string, mime_type: string, size_bytes: int}
     */
    public function upload(array $file): ?array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        $temporaryFile = $this->validatedTemporaryFile($file);
        $mimeType = ($this->mimeDetector)($temporaryFile);
        if (! in_array($mimeType, ['application/pdf', 'image/jpeg', 'image/png'], true)) {
            throw new InvalidArgumentException('Material must be a PDF, JPEG, or PNG file.');
        }

        $resource = fopen($temporaryFile, 'rb');
        if ($resource === false) {
            throw new RuntimeException('Material could not be read.');
        }

        $objectKey = S3ObjectStorage::materialKey();
        try {
            $this->storage->putPrivate($objectKey, Utils::streamFor($resource), $mimeType);
        } finally {
            if (is_resource($resource)) {
                fclose($resource);
            }
        }

        return ['object_key' => $objectKey, 'mime_type' => $mimeType, 'size_bytes' => (int) $file['size']];
    }

    /** @param array<string, mixed> $file */
    private function validatedTemporaryFile(array $file): string
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new InvalidArgumentException('Material upload failed.');
        }

        $size = $file['size'] ?? null;
        $temporaryFile = $file['tmp_name'] ?? null;
        if (! is_int($size) && ! ctype_digit((string) $size)) {
            throw new InvalidArgumentException('Material size is invalid.');
        }

        $size = (int) $size;
        if (
            $size < 1
            || $size > self::MAX_MATERIAL_BYTES
            || ! is_string($temporaryFile)
            || ! ($this->uploadedFileChecker)($temporaryFile)
        ) {
            throw new InvalidArgumentException('Material upload is invalid.');
        }

        return $temporaryFile;
    }

    private static function detectMimeType(string $temporaryFile): string
    {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo === false) {
            throw new RuntimeException('Unable to inspect material type.');
        }

        try {
            $mimeType = finfo_file($finfo, $temporaryFile);
        } finally {
            finfo_close($finfo);
        }

        if (! is_string($mimeType)) {
            throw new RuntimeException('Unable to inspect material type.');
        }

        return strtolower($mimeType);
    }
}
