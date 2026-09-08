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

        public function testRecordsDeniedAccessWithoutSigning(): void
        {
            $auditResults = [];
            $controller = new ProtectedDownloadController(
                $this->storage,
                new AccessPolicy(static fn (int $userId): string => 'pending'),
                static fn (int $materialId): array => ['object_key' => self::materialKey(), 'is_published' => true],
                static function (int $materialId, int $userId, string $result) use (&$auditResults): void {
                    $auditResults[] = $result;
                },
            );

            $response = $controller->view(15, 9);

            self::assertSame(403, $response->get_status());
            self::assertSame(['denied_membership'], $auditResults);
            self::assertSame(0, $this->storage->temporaryUrlCalls);
        }

        public function testApprovedUserReceivesShortLivedUrl(): void
        {
            $response = $this->approvedController()->view(15, 9);

            self::assertSame(200, $response->get_status());
            self::assertSame(120, $this->storage->lastTtl);
            self::assertSame('https://storage.example.test/' . self::materialKey(), $response->get_data()['url']);
        }

        public function testRecordsOneViewAfterASuccessfulSignedUrlIsIssued(): void
        {
            $views = [];
            $controller = new ProtectedDownloadController(
                $this->storage,
                new AccessPolicy(static fn (int $userId): string => 'approved'),
                static fn (int $materialId): array => ['object_key' => self::materialKey(), 'is_published' => true],
                null,
                null,
                static function (int $materialId, int $userId) use (&$views): void {
                    $views[] = [$materialId, $userId];
                },
            );

            self::assertSame(200, $controller->view(15, 9)->get_status());
            self::assertSame([[15, 9]], $views);
        }

        public function testDoesNotSignUnavailableMaterial(): void
        {
            $controller = $this->controllerFor(true, ['object_key' => self::materialKey(), 'is_published' => false]);
            self::assertSame(404, $controller->view(15, 9)->get_status());
            self::assertSame(0, $this->storage->temporaryUrlCalls);
        }

        public function testViewerPayloadIncludesPolicyAndAuthenticatedWatermark(): void
        {
            $controller = new ProtectedDownloadController(
                $this->storage,
                new AccessPolicy(static fn (int $id): string => 'approved'),
                static fn (int $id): array => [
                    'object_key' => self::materialKey(),
                    'is_published' => true,
                    'mime_type' => 'application/pdf',
                    'download_allowed' => false,
                ],
                null,
                static fn (int $id): array => ['name' => '테스트 회원', 'hospital' => '테스트 의원'],
            );
            $before = time();
            $data = $controller->view(15, 9)->get_data();
            self::assertSame('application/pdf', $data['mimeType']);
            self::assertFalse($data['downloadAllowed']);
            self::assertSame('테스트 회원', $data['watermark']['name']);
            self::assertGreaterThanOrEqual($before + 120, $data['expiresAt']);
            self::assertLessThanOrEqual(time() + 120, $data['expiresAt']);
        }

        public function testAuditWritePrecedesSigning(): void
        {
            $events = [];
            $storage = new FakeObjectStorage();
            $storage->onTemporaryUrl = static function () use (&$events): void {
                $events[] = 'signed';
            };
            $controller = new ProtectedDownloadController(
                $storage,
                new AccessPolicy(static fn (int $userId): string => 'approved'),
                static fn (int $materialId): array => ['object_key' => self::materialKey(), 'is_published' => true],
                static function (int $materialId, int $userId, string $result) use (&$events): void {
                    $events[] = $result;
                },
            );

            $response = $controller->view(15, 9);

            self::assertSame(200, $response->get_status());
            self::assertSame(['granted', 'signed'], $events);
        }

        public function testAuditFailureFailsClosedBeforeSigning(): void
        {
            $controller = new ProtectedDownloadController(
                $this->storage,
                new AccessPolicy(static fn (int $userId): string => 'approved'),
                static fn (int $materialId): array => ['object_key' => self::materialKey(), 'is_published' => true],
                static function (int $materialId, int $userId, string $result): void {
                    throw new \RuntimeException('Audit unavailable');
                },
            );

            $response = $controller->view(15, 9);

            self::assertSame(503, $response->get_status());
            self::assertSame(0, $this->storage->temporaryUrlCalls);
        }

        public function testRejectsUnauthenticatedUserWithoutSigning(): void
        {
            $response = $this->approvedController()->view(15, 0);

            self::assertSame(401, $response->get_status());
            self::assertSame(0, $this->storage->temporaryUrlCalls);
        }

        public function testDoesNotSignMaterialBlockedByPolicy(): void
        {
            $controller = $this->controllerFor(true, [
                'object_key' => self::materialKey(),
                'is_published' => true,
                'can_view' => false,
            ]);

            $response = $controller->view(15, 9);

            self::assertSame(404, $response->get_status());
            self::assertSame(0, $this->storage->temporaryUrlCalls);
        }

        public function testDoesNotSignNonGeneratedMaterialKey(): void
        {
            $controller = $this->controllerFor(true, [
                'object_key' => 'materials/not-a-uuid',
                'is_published' => true,
            ]);

            $response = $controller->view(15, 9);

            self::assertSame(404, $response->get_status());
            self::assertSame(0, $this->storage->temporaryUrlCalls);
        }

        private function approvedController(): ProtectedDownloadController
        {
            return $this->controllerFor(true);
        }

        /** @param array{object_key: string, is_published: bool, can_view?: bool}|null $material */
        private function controllerFor(bool $approved, ?array $material = null): ProtectedDownloadController
        {
            return new ProtectedDownloadController(
                $this->storage,
                new AccessPolicy(static fn (int $userId): string => $approved ? 'approved' : 'pending'),
                static fn (int $materialId): ?array => $material ?? [
                    'object_key' => self::materialKey(),
                    'is_published' => true,
                ],
            );
        }

        private static function materialKey(): string
        {
            return 'materials/00000000-0000-4000-8000-000000000001';
        }
    }

    final class FakeObjectStorage implements ObjectStorage
    {
        public int $temporaryUrlCalls = 0;
        public int $lastTtl = 0;
        public ?\Closure $onTemporaryUrl = null;

        public function putPrivate(string $key, StreamInterface $body, string $contentType): void
        {
        }

        public function temporaryUrl(string $key, int $ttlSeconds): UriInterface
        {
            $this->temporaryUrlCalls++;
            $this->lastTtl = $ttlSeconds;
            if ($this->onTemporaryUrl !== null) {
                ($this->onTemporaryUrl)();
            }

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
        public function getPath(): string { return '/materials/00000000-0000-4000-8000-000000000001'; }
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
