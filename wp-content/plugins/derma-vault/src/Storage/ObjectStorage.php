<?php

declare(strict_types=1);

namespace DermaVault\Storage;

use Psr\Http\Message\StreamInterface;
use Psr\Http\Message\UriInterface;

interface ObjectStorage
{
    public function putPrivate(string $key, StreamInterface $body, string $contentType): void;

    public function temporaryUrl(string $key, int $ttlSeconds): UriInterface;

    public function delete(string $key): void;
}
