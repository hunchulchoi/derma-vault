<?php

declare(strict_types=1);

namespace DermaVault\Tests\Unit\Content;

use DermaVault\Content\AdminFields;
use DermaVault\Content\AdminMaterialUpload;
use DermaVault\Storage\ObjectStorage;
use DermaVault\Storage\S3ObjectStorage;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\StreamInterface;
use Psr\Http\Message\UriInterface;

final class AdminMaterialUploadTest extends TestCase
{
    private AdminMaterialRecordingStorage $storage;
    private string $temporaryFile;

    protected function setUp(): void
    {
        derma_vault_test_reset();
        $this->temporaryFile = (string) tempnam(sys_get_temp_dir(), 'dv-material-');
        file_put_contents($this->temporaryFile, '%PDF-1.4 material');
        $this->storage = new AdminMaterialRecordingStorage();
    }

    protected function tearDown(): void
    {
        if (is_file($this->temporaryFile)) {
            unlink($this->temporaryFile);
        }
    }

    public function testMaterialEditorUploadStoresAGeneratedPrivateKeyAndDetectedMimeType(): void
    {
        $this->post(31);
        $fields = new AdminFields($this->uploadFor('application/pdf'));
        $_POST = ['_derma_vault_nonce' => 'valid-nonce', 'derma_vault' => []];
        $_FILES = ['derma_vault_material_file' => $this->file()];

        $fields->savePost(31);

        $key = (string) get_post_meta(31, 'derma_object_key', true);
        self::assertTrue(S3ObjectStorage::isMaterialKey($key));
        self::assertSame($key, array_key_first($this->storage->objects));
        self::assertSame('application/pdf', get_post_meta(31, 'derma_mime_type', true));
        self::assertSame((string) filesize($this->temporaryFile), get_post_meta(31, 'derma_file_size_bytes', true));
    }

    public function testInvalidEditorUploadKeepsTheExistingObjectKeyAndShowsAnError(): void
    {
        $this->post(32);
        $oldKey = 'materials/00000000-0000-4000-8000-000000000001';
        update_post_meta(32, 'derma_object_key', $oldKey);
        $_POST = ['_derma_vault_nonce' => 'valid-nonce', 'derma_vault' => []];
        $_FILES = ['derma_vault_material_file' => $this->file()];
        $fields = new AdminFields($this->uploadFor('text/plain'));

        $fields->savePost(32);

        self::assertSame($oldKey, get_post_meta(32, 'derma_object_key', true));
        self::assertSame('invalid-content-fields', $GLOBALS['derma_vault_test_settings_errors'][0]['code']);
        self::assertSame([], $this->storage->objects);
    }

    public function testUploadValidatorRejectsFilesOverTheBoundedLimit(): void
    {
        $file = $this->file();
        $file['size'] = AdminMaterialUpload::MAX_MATERIAL_BYTES + 1;

        $this->expectException(InvalidArgumentException::class);
        $this->uploadFor('application/pdf')->upload($file);
    }

    private function post(int $postId): void
    {
        $GLOBALS['derma_vault_test_posts'][$postId] = ['post_type' => 'dv_material'];
    }

    private function uploadFor(string $mimeType): AdminMaterialUpload
    {
        return new AdminMaterialUpload(
            $this->storage,
            static fn (string $path): bool => is_file($path),
            static fn (string $path): string => $mimeType,
        );
    }

    /** @return array<string, mixed> */
    private function file(): array
    {
        return [
            'error' => UPLOAD_ERR_OK,
            'size' => filesize($this->temporaryFile),
            'tmp_name' => $this->temporaryFile,
            'name' => 'guide.pdf',
        ];
    }
}

final class AdminMaterialRecordingStorage implements ObjectStorage
{
    /** @var array<string, string> */
    public array $objects = [];

    public function putPrivate(string $key, StreamInterface $body, string $contentType): void
    {
        $this->objects[$key] = (string) $body;
    }

    public function temporaryUrl(string $key, int $ttlSeconds): UriInterface
    {
        throw new \LogicException('Not used by this test.');
    }

    public function delete(string $key): void
    {
        unset($this->objects[$key]);
    }
}
