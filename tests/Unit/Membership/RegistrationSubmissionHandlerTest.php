<?php

declare(strict_types=1);

namespace DermaVault\Tests\Unit\Membership;

use DermaVault\Membership\RegistrationService;
use DermaVault\Membership\RegistrationSubmissionHandler;
use DermaVault\Storage\ObjectStorage;
use DermaVault\Storage\S3ObjectStorage;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\StreamInterface;
use Psr\Http\Message\UriInterface;

final class RegistrationSubmissionHandlerTest extends TestCase
{
    private RecordingEvidenceStorage $storage;
    private RegistrationSubmissionHandler $handler;
    private string $temporaryFile;

    protected function setUp(): void
    {
        derma_vault_test_reset();
        $this->temporaryFile = (string) tempnam(sys_get_temp_dir(), 'dv-evidence-');
        file_put_contents($this->temporaryFile, '%PDF-1.4 evidence');
        $this->storage = new RecordingEvidenceStorage();
        $this->handler = new RegistrationSubmissionHandler(
            new RegistrationService(),
            $this->storage,
            static fn (string $path): bool => is_file($path),
            static fn (string $path): string => 'application/pdf',
        );
    }

    protected function tearDown(): void
    {
        if (is_file($this->temporaryFile)) {
            unlink($this->temporaryFile);
        }
    }

    public function testStoresAcceptedEvidenceUnderAGeneratedPrivateKeyBeforeRegistration(): void
    {
        $memberId = $this->handler->submit($this->validInput(), $this->validFile());

        self::assertCount(1, $this->storage->objects);
        self::assertTrue(S3ObjectStorage::isEvidenceKey(array_key_first($this->storage->objects)));
        self::assertSame('application/pdf', $this->storage->contentTypes[0]);
        self::assertSame(array_key_first($this->storage->objects), get_user_meta($memberId, 'derma_evidence_object_key', true));
    }

    public function testRejectsOversizedEvidenceBeforeItReachesObjectStorage(): void
    {
        $file = $this->validFile();
        $file['size'] = RegistrationSubmissionHandler::MAX_EVIDENCE_BYTES + 1;

        $this->expectException(InvalidArgumentException::class);

        try {
            $this->handler->submit($this->validInput(), $file);
        } finally {
            self::assertSame([], $this->storage->objects);
        }
    }

    public function testRejectsEvidenceWithAnUnsupportedDetectedMimeType(): void
    {
        $handler = new RegistrationSubmissionHandler(
            new RegistrationService(),
            $this->storage,
            static fn (string $path): bool => is_file($path),
            static fn (string $path): string => 'text/plain',
        );

        $this->expectException(InvalidArgumentException::class);
        $handler->submit($this->validInput(), $this->validFile());
    }

    /** @return array<string, mixed> */
    private function validInput(): array
    {
        return [
            'name' => 'Dr Kim',
            'hospital' => 'Derma Clinic',
            'email' => 'dr.kim@example.test',
            'phone' => '010-1234-5678',
            'password' => 'not-persisted-by-this-test',
            'identifier_type' => 'business_registration',
            'identifier' => '123-45-67890',
            'privacy_consent' => '1',
        ];
    }

    /** @return array<string, mixed> */
    private function validFile(): array
    {
        return [
            'error' => UPLOAD_ERR_OK,
            'size' => filesize($this->temporaryFile),
            'tmp_name' => $this->temporaryFile,
            'name' => 'evidence.pdf',
        ];
    }
}

final class RecordingEvidenceStorage implements ObjectStorage
{
    /** @var array<string, string> */
    public array $objects = [];

    /** @var list<string> */
    public array $contentTypes = [];

    public function putPrivate(string $key, StreamInterface $body, string $contentType): void
    {
        $this->objects[$key] = (string) $body;
        $this->contentTypes[] = $contentType;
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
