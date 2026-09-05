<?php

declare(strict_types=1);

namespace DermaVault\Content;

use DermaVault\Storage\ObjectStorage;
use DermaVault\Storage\S3ObjectStorage;

final class MaterialUpload
{
    public function __construct(private readonly ObjectStorage $storage)
    {
    }

    public function register(): void
    {
        add_action('before_delete_post', [$this, 'deletePermanently']);
    }

    public function deletePermanently(int $postId): void
    {
        if (get_post_type($postId) !== 'dv_material') {
            return;
        }

        $key = (string) get_post_meta($postId, 'derma_object_key', true);
        if (! S3ObjectStorage::isMaterialKey($key)) {
            return;
        }

        $this->storage->delete($key);
    }
}
