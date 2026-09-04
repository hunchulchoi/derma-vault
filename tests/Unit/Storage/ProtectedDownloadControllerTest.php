<?php

declare(strict_types=1);

namespace {
    if (! class_exists('WP_REST_Response')) {
        final class WP_REST_Response
        {
            /** @param array<string, mixed> $data */
            public function __construct(private readonly array $data, private readonly int $status)
            {
            }

            public function get_status(): int
            {
                return $this->status;
            }

            /** @return array<string, mixed> */
            public function get_data(): array
            {
                return $this->data;
            }
        }
    }
}

namespace DermaVault\Tests\Unit\Storage {
    use DermaVault\Membership\AccessPolicy;
    use DermaVault\Storage\ObjectStorage;
    use DermaVault\Storage\ProtectedDownloadController;
    use PHPUnit\Framework\TestCase;
    use Psr\Http\Message\StreamInterface;
    use Psr\Http\Message\UriInterface;

    final class ProtectedDownloadControllerTest extends TestCase
    {
        private FakeObjectStorage $storage;
        private ProtectedDownloadController $controller;

        protected function setUp(): void
        {
            $this->storage = new FakeObjectStorage();
            $this->controller = $this->controllerFor(false);
        }

        public function testDeniesUnapprovedUserWithoutSigning(): void
        {
            $response = $this->controller->view(15, 9);

            self::assertSame(403, $response->get_status());
            self::assertSame(0, $this->storage->temporaryUrlCalls);
        }

        public function testApprovedUserReceivesShortLivedUrl(): void
        {
            $response = $this->approvedController()->view(15, 9);

            self::assertSame(200, $response->get_status());
            self::assertSame(120, $this->storage->lastTtl);
            self::assertSame('https://storage.example.test/materials/opaque-id', $response->get_data()['url']);
        }

        public function testDoesNotSignUnavailableMaterial(): void
        {
            $controller = $this->controllerFor(true, ['object_key' => 'materials/opaque-id', 'is_published' => false]);

            $response = $controller->view(15, 9);

            self::assertSame(404, $response->get_status());
            self::assertSame(0, $this->storage->temporaryUrlCalls);
        }

        private function approvedController(): ProtectedDownloadController
        {
            return $this->controllerFor(true);
        }

        /** @param array{object_key: string, is_published: bool}|null $material */
        private function controllerFor(bool $approved, ?array $material = null): ProtectedDownloadController
        {
            return new ProtectedDownloadController(
                $this->storage,
                new AccessPolicy(static fn (int $userId): string => $approved ? 'approved' : 'pending'),
                static fn (int $materialId): ?array => $material ?? [
                    'object_key' => 'materials/opaque-id',
                    'is_published' => true,
                ],
            );
        }
    }

    final class FakeObjectStorage implements ObjectStorage
    {
        public int $temporaryUrlCalls = 0;
        public int $lastTtl = 0;

        public function putPrivate(string $key, StreamInterface $body, string $contentType): void
        {
        }

        public function temporaryUrl(string $key, int $ttlSeconds): UriInterface
        {
            $this->temporaryUrlCalls++;
            $this->lastTtl = $ttlSeconds;

            return new FakeUri('https://storage.example.test/' . $key);
        }

        public function delete(string $key): void
        {
        }
    }

    final class FakeUri implements UriInterface
    {
        public function __construct(private readonly string $uri)
        {
        }

        public function __toString(): string { return $this->uri; }
        public function getScheme(): string { return 'https'; }
        public function getAuthority(): string { return 'storage.example.test'; }
        public function getUserInfo(): string { return ''; }
        public function getHost(): string { return 'storage.example.test'; }
        public function getPort(): ?int { return null; }
        public function getPath(): string { return '/materials/opaque-id'; }
        public function getQuery(): string { return ''; }
        public function getFragment(): string { return ''; }
        public function withScheme(string $scheme): UriInterface { return $this; }
        public function withUserInfo(string $user, ?string $password = null): UriInterface { return $this; }
        public function withHost(string $host): UriInterface { return $this; }
        public function withPort(?int $port): UriInterface { return $this; }
        public function withPath(string $path): UriInterface { return $this; }
        public function withQuery(string $query): UriInterface { return $this; }
        public function withFragment(string $fragment): UriInterface { return $this; }
    }
}
