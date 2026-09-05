<?php

declare(strict_types=1);

namespace DermaVault\Membership;

use DermaVault\Storage\ObjectStorage;
use DermaVault\Storage\S3ObjectStorage;
use GuzzleHttp\Psr7\Utils;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

final class RegistrationSubmissionHandler
{
    public const NONCE_ACTION = 'dv_register';
    public const MAX_EVIDENCE_BYTES = 10 * 1024 * 1024;

    /** @var \Closure(string): bool */
    private readonly \Closure $uploadedFileChecker;

    /** @var \Closure(string): string */
    private readonly \Closure $mimeDetector;

    public function __construct(
        private readonly RegistrationService $registrationService,
        private readonly ObjectStorage $storage,
        ?callable $uploadedFileChecker = null,
        ?callable $mimeDetector = null,
    ) {
        $this->uploadedFileChecker = \Closure::fromCallable($uploadedFileChecker ?? 'is_uploaded_file');
        $this->mimeDetector = \Closure::fromCallable($mimeDetector ?? self::detectMimeType(...));
    }

    public function handle(): never
    {
        $nonce = isset($_POST['_wpnonce']) ? (string) $_POST['_wpnonce'] : '';
        if (wp_verify_nonce($nonce, self::NONCE_ACTION) === false) {
            $this->redirect('/register/?dv_error=registration');
        }

        $input = is_array($_POST) ? $_POST : [];
        $file = isset($_FILES['evidence']) && is_array($_FILES['evidence']) ? $_FILES['evidence'] : [];

        try {
            $this->submit($input, $file);
        } catch (Throwable) {
            $this->redirect('/register/?dv_error=registration');
        }

        $this->redirect('/pending/?registered=1');
    }

    /**
     * @param array<string, mixed> $input
     * @param array<string, mixed> $file
     */
    public function submit(array $input, array $file): int
    {
        $temporaryFile = $this->validatedTemporaryFile($file);
        $mimeType = ($this->mimeDetector)($temporaryFile);
        if (! in_array($mimeType, ['application/pdf', 'image/jpeg', 'image/png'], true)) {
            throw new InvalidArgumentException('Evidence must be a PDF, JPEG, or PNG file.');
        }

        $resource = fopen($temporaryFile, 'rb');
        if ($resource === false) {
            throw new RuntimeException('Evidence could not be read.');
        }

        $objectKey = S3ObjectStorage::evidenceKey();
        try {
            $this->storage->putPrivate($objectKey, Utils::streamFor($resource), $mimeType);
            return $this->registrationService->register(array_merge($input, [
                'evidence_object_key' => $objectKey,
            ]));
        } catch (Throwable $exception) {
            try {
                $this->storage->delete($objectKey);
            } catch (Throwable) {
                // The retention task can retry a stored key; preserve the original registration failure.
            }

            throw $exception;
        } finally {
            if (is_resource($resource)) {
                fclose($resource);
            }
        }
    }

    /** @param array<string, mixed> $file */
    private function validatedTemporaryFile(array $file): string
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new InvalidArgumentException('Evidence upload failed.');
        }

        $size = $file['size'] ?? null;
        $temporaryFile = $file['tmp_name'] ?? null;
        if (! is_int($size) && ! ctype_digit((string) $size)) {
            throw new InvalidArgumentException('Evidence size is invalid.');
        }

        $size = (int) $size;
        if (
            $size < 1
            || $size > self::MAX_EVIDENCE_BYTES
            || ! is_string($temporaryFile)
            || ! ($this->uploadedFileChecker)($temporaryFile)
        ) {
            throw new InvalidArgumentException('Evidence upload is invalid.');
        }

        return $temporaryFile;
    }

    private static function detectMimeType(string $temporaryFile): string
    {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo === false) {
            throw new RuntimeException('Unable to inspect evidence type.');
        }

        try {
            $mimeType = finfo_file($finfo, $temporaryFile);
        } finally {
            finfo_close($finfo);
        }

        if (! is_string($mimeType)) {
            throw new RuntimeException('Unable to inspect evidence type.');
        }

        return strtolower($mimeType);
    }

    private function redirect(string $path): never
    {
        wp_safe_redirect(home_url($path));
        exit;
    }
}
