<?php

declare(strict_types=1);

namespace DermaVault\Tests\Unit\Content;

use DermaVault\Content\MaterialUpload;
use DermaVault\Storage\ObjectStorage;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\StreamInterface;
use Psr\Http\Message\UriInterface;

final class MaterialUploadTest extends TestCase
{
    private RecordingStorage $storage;
    private MaterialUpload $upload;

    protected function setUp(): void
    {
        derma_vault_test_reset();
        $this->storage = new RecordingStorage();
        $this->upload = new MaterialUpload($this->storage);
        $this->upload->register();
    }

    public function testTrashingMaterialDoesNotDeleteTheMinioObject(): void
    {
        $this->material(41, 'materials/00000000-0000-4000-8000-000000000001');

        wp_trash_post(41);

        self::assertSame([], $this->storage->deletedKeys);
    }

    public function testPermanentDeletionRemovesOnlyValidatedMaterialObject(): void
    {
        $this->material(42, 'materials/00000000-0000-4000-8000-000000000002');

        derma_vault_test_do_action('before_delete_post', 42);

        self::assertSame(['materials/00000000-0000-4000-8000-000000000002'], $this->storage->deletedKeys);
    }

    public function testPermanentDeletionLeavesNonMaterialAndInvalidKeysUntouched(): void
    {
        $GLOBALS['derma_vault_test_posts'][43] = ['post_type' => 'post'];
        update_post_meta(43, 'derma_object_key', 'materials/00000000-0000-4000-8000-000000000003');
        $this->material(44, 'evidence/00000000-0000-4000-8000-000000000004');
        $this->material(45, 'materials/------------------------------------');

        derma_vault_test_do_action('before_delete_post', 43);
        derma_vault_test_do_action('before_delete_post', 44);
        derma_vault_test_do_action('before_delete_post', 45);

        self::assertSame([], $this->storage->deletedKeys);
    }

    private function material(int $postId, string $key): void
    {
        $GLOBALS['derma_vault_test_posts'][$postId] = ['post_type' => 'dv_material'];
        update_post_meta($postId, 'derma_object_key', $key);
    }
}

final class RecordingStorage implements ObjectStorage
{
    /** @var list<string> */
    public array $deletedKeys = [];

    public function putPrivate(string $key, StreamInterface $body, string $contentType): void
    {
    }

    public function temporaryUrl(string $key, int $ttlSeconds): UriInterface
    {
        throw new \LogicException('Not used by this test.');
    }

    public function delete(string $key): void
    {
        $this->deletedKeys[] = $key;
    }
}
