<?php

declare(strict_types=1);

namespace DermaVault\Tests\Integration;

use DermaVault\Membership\AdminMemberPage;
use DermaVault\Membership\RegistrationService;
use DermaVault\Storage\ObjectStorage;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\StreamInterface;
use Psr\Http\Message\UriInterface;

final class AdminMemberPageTest extends TestCase
{
    protected function setUp(): void
    {
        derma_vault_test_reset();
    }

    public function testRegistersARestrictedMembershipMenuAndReviewAction(): void
    {
        $page = new AdminMemberPage(new RegistrationService());
        $page->register();
        derma_vault_test_do_action('admin_menu');

        self::assertSame('manage_options', $GLOBALS['derma_vault_test_menus'][0]['capability']);
        self::assertArrayHasKey('admin_post_derma_vault_member_review', $GLOBALS['derma_vault_test_actions']);
    }

    public function testDetailMasksTheDecryptedIdentifierAndProvidesNonceProtectedReviewForm(): void
    {
        $memberId = (new RegistrationService())->register([
            'name' => 'Dr Kim',
            'hospital' => 'Derma Clinic',
            'email' => 'dr.kim@example.test',
            'phone' => '010-1234-5678',
            'password' => 'Correct-Horse-1',
            'identifier_type' => 'medical_license',
            'identifier' => 'MED-12345',
            'evidence_object_key' => 'evidence/00000000-0000-4000-8000-000000000001',
            'privacy_consent' => true,
        ]);
        $_GET['member'] = (string) $memberId;

        ob_start();
        (new AdminMemberPage(new RegistrationService()))->renderPage();
        $html = (string) ob_get_clean();

        self::assertStringNotContainsString('MED-12345', $html);
        self::assertStringContainsString('ME•••••45', $html);
        self::assertStringContainsString('derma-vault-member-action', $html);
        self::assertStringContainsString('derma_vault_member_review', $html);
        self::assertStringContainsString('derma_vault_view_evidence', $html);
    }

    public function testEvidenceReviewCreatesAShortLivedUrlOnlyAfterRecordingAdminAccess(): void
    {
        $memberId = (new RegistrationService())->register([
            'name' => 'Dr Kim',
            'hospital' => 'Derma Clinic',
            'email' => 'dr.kim@example.test',
            'phone' => '010-1234-5678',
            'password' => 'Correct-Horse-1',
            'identifier_type' => 'medical_license',
            'identifier' => 'MED-12345',
            'evidence_object_key' => 'evidence/00000000-0000-4000-8000-000000000001',
            'privacy_consent' => true,
        ]);
        $storage = new EvidenceViewStorage();
        $page = new AdminMemberPage(new RegistrationService(), $storage);

        $url = $page->evidenceUrl($memberId, 'valid-nonce');

        self::assertSame('https://storage.example.test/evidence', $url);
        self::assertSame(120, $storage->ttl);
        self::assertSame('registration_evidence_access', $GLOBALS['derma_vault_test_audit_rows'][0]['event_type']);
        self::assertSame($memberId, $GLOBALS['derma_vault_test_audit_rows'][0]['user_id']);
        self::assertSame(99, $GLOBALS['derma_vault_test_audit_rows'][0]['admin_id']);
        self::assertArrayNotHasKey('evidence_object_key', $GLOBALS['derma_vault_test_audit_rows'][0]);
    }
}

final class EvidenceViewStorage implements ObjectStorage
{
    public int $ttl = 0;

    public function putPrivate(string $key, StreamInterface $body, string $contentType): void
    {
        throw new \LogicException('Not used by this test.');
    }

    public function temporaryUrl(string $key, int $ttlSeconds): UriInterface
    {
        $this->ttl = $ttlSeconds;

        return new class implements UriInterface {
            public function __toString(): string { return 'https://storage.example.test/evidence'; }
            public function getScheme(): string { return 'https'; }
            public function getAuthority(): string { return 'storage.example.test'; }
            public function getUserInfo(): string { return ''; }
            public function getHost(): string { return 'storage.example.test'; }
            public function getPort(): ?int { return null; }
            public function getPath(): string { return '/evidence'; }
            public function getQuery(): string { return ''; }
            public function getFragment(): string { return ''; }
            public function withScheme(string $scheme): UriInterface { return $this; }
            public function withUserInfo(string $user, ?string $password = null): UriInterface { return $this; }
            public function withHost(string $host): UriInterface { return $this; }
            public function withPort(?int $port): UriInterface { return $this; }
            public function withPath(string $path): UriInterface { return $this; }
            public function withQuery(string $query): UriInterface { return $this; }
            public function withFragment(string $fragment): UriInterface { return $this; }
        };
    }

    public function delete(string $key): void
    {
        throw new \LogicException('Not used by this test.');
    }
}
