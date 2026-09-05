<?php

declare(strict_types=1);

namespace DermaVault\Tests\Unit\Audit;

use DermaVault\Audit\AuditLogger;
use PHPUnit\Framework\TestCase;

final class AuditLoggerTest extends TestCase
{
    protected function setUp(): void
    {
        derma_vault_test_reset();
    }

    public function testProtectedMaterialAccessIsPersistedWithoutAnObjectUrl(): void
    {
        $_SERVER['REMOTE_ADDR'] = '203.0.113.44';
        $_SERVER['HTTP_USER_AGENT'] = '<script>bad()</script>' . str_repeat('A', 300);

        (new AuditLogger())->logProtectedMaterialAccess(9, 15, 'granted');

        self::assertSame(9, $GLOBALS['derma_vault_test_audit_rows'][0]['user_id']);
        self::assertSame(15, $GLOBALS['derma_vault_test_audit_rows'][0]['material_id']);
        self::assertSame('protected_material_access', $GLOBALS['derma_vault_test_audit_rows'][0]['event_type']);
        self::assertSame('granted', $GLOBALS['derma_vault_test_audit_rows'][0]['result']);
        self::assertArrayNotHasKey('url', $GLOBALS['derma_vault_test_audit_rows'][0]);
        self::assertSame(
            hash_hmac('sha256', '203.0.113.44', wp_salt('auth')),
            $GLOBALS['derma_vault_test_audit_rows'][0]['ip_hash'],
        );
        self::assertNotSame('203.0.113.44', $GLOBALS['derma_vault_test_audit_rows'][0]['ip_hash']);
        self::assertSame(255, strlen($GLOBALS['derma_vault_test_audit_rows'][0]['user_agent']));
        self::assertStringNotContainsString('<script>', $GLOBALS['derma_vault_test_audit_rows'][0]['user_agent']);
    }

    public function testFailedAuditInsertRaisesAnException(): void
    {
        $GLOBALS['derma_vault_test_audit_insert_succeeds'] = false;

        $this->expectException(\RuntimeException::class);
        (new AuditLogger())->logMembershipChange(9, 99, 'pending', 'approved');
    }
}
