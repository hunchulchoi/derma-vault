<?php

declare(strict_types=1);

namespace DermaVault\Tests\Unit\Storage;

use DermaVault\Membership\RegistrationService;
use DermaVault\Storage\EvidenceRetention;
use DermaVault\Storage\ObjectStorage;
use DermaVault\Storage\S3ObjectStorage;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\StreamInterface;
use Psr\Http\Message\UriInterface;

final class EvidenceRetentionTest extends TestCase
{
    protected function setUp(): void
    {
        derma_vault_test_reset();
    }

    public function testExpiredRegisteredEvidenceIsDeletedAndMetadataIsCleared(): void
    {
        $userId = (new RegistrationService())->register($this->validRegistration());
        update_user_meta($userId, 'derma_evidence_delete_after', gmdate('c', time() - DAY_IN_SECONDS));
        $storage = new RetentionFakeStorage();

        (new EvidenceRetention($storage))->deleteExpiredEvidence();

        self::assertSame(['evidence/00000000-0000-4000-8000-000000000001'], $storage->deletedKeys);
        self::assertSame('', get_user_meta($userId, 'derma_evidence_object_key', true));
        self::assertSame('', get_user_meta($userId, 'derma_evidence_delete_after', true));
    }

    public function testFailedEvidenceDeletionPreservesMetadataForRetry(): void
    {
        $userId = (new RegistrationService())->register($this->validRegistration());
        update_user_meta($userId, 'derma_evidence_delete_after', gmdate('c', time() - DAY_IN_SECONDS));
        $storage = new RetentionFakeStorage();
        $storage->failDelete = true;

        $this->expectException(\RuntimeException::class);

        try {
            (new EvidenceRetention($storage))->deleteExpiredEvidence();
        } finally {
            self::assertSame('evidence/00000000-0000-4000-8000-000000000001', get_user_meta($userId, 'derma_evidence_object_key', true));
            self::assertNotSame('', get_user_meta($userId, 'derma_evidence_delete_after', true));
        }
    }

    /** @return array<string, mixed> */
    private function validRegistration(): array
    {
        return [
            'name' => 'Dr Kim',
            'hospital' => 'Derma Clinic',
            'email' => 'dr.kim@example.test',
            'phone' => '010-1234-5678',
            'password' => 'Correct-Horse-1',
            'identifier_type' => 'medical_license',
            'identifier' => 'MED-00001',
            'evidence_object_key' => 'evidence/00000000-0000-4000-8000-000000000001',
            'privacy_consent' => true,
        ];
    }
}

final class RetentionFakeStorage implements ObjectStorage
{
    /** @var list<string> */
    public array $deletedKeys = [];
    public bool $failDelete = false;

    public function putPrivate(string $key, StreamInterface $body, string $contentType): void
    {
    }

    public function temporaryUrl(string $key, int $ttlSeconds): UriInterface
    {
        throw new \LogicException('Not used by evidence retention.');
    }

    public function delete(string $key): void
    {
        if (! S3ObjectStorage::isEvidenceKey($key)) {
            throw new \InvalidArgumentException('Private evidence key required.');
        }

        if ($this->failDelete) {
            throw new \RuntimeException('Storage unavailable');
        }

        $this->deletedKeys[] = $key;
    }
}
