<?php

declare(strict_types=1);

namespace DermaVault\Tests\Integration;

use DermaVault\Storage\S3ObjectStorage;
use GuzzleHttp\Psr7\Utils;
use GuzzleHttp\Client;
use PHPUnit\Framework\TestCase;

final class MinioStorageTest extends TestCase
{
    public function testPrivateObjectCanBePutReadWithTemporaryUrlAndDeleted(): void
    {
        if (getenv('RUN_MINIO_TESTS') !== '1') {
            self::markTestSkipped('Set RUN_MINIO_TESTS=1 to run against MinIO.');
        }

        $storage = S3ObjectStorage::fromEnvironment();
        $key = S3ObjectStorage::materialKey();
        $contents = 'derma-vault-minio-round-trip';
        $uploaded = false;

        try {
            $storage->putPrivate($key, Utils::streamFor($contents), 'text/plain');
            $uploaded = true;
            $url = $storage->temporaryUrl($key, 120);
            parse_str((string) parse_url((string) $url, PHP_URL_QUERY), $parameters);
            $response = (new Client())->get((string) $url);

            self::assertSame('120', $parameters['X-Amz-Expires'] ?? null);
            self::assertSame(200, $response->getStatusCode());
            self::assertSame($contents, (string) $response->getBody());
            // Remove all signature parameters; an anonymous reader must be rejected.
            $anonymous = (new Client())->get((string) $url->withQuery(''), [
                'http_errors' => false,
                'allow_redirects' => false,
                'timeout' => 15,
            ]);
            self::assertContains($anonymous->getStatusCode(), [401, 403], 'Anonymous object access must be denied.');
        } finally {
            if ($uploaded) {
                $storage->delete($key);
            }
        }
    }
}
