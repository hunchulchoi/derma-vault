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
        (new AuditLogger())->logProtectedMaterialAccess(9, 15, 'granted');

        self::assertSame(9, $GLOBALS['derma_vault_test_audit_rows'][0]['user_id']);
        self::assertSame(15, $GLOBALS['derma_vault_test_audit_rows'][0]['material_id']);
        self::assertSame('protected_material_access', $GLOBALS['derma_vault_test_audit_rows'][0]['event_type']);
        self::assertSame('granted', $GLOBALS['derma_vault_test_audit_rows'][0]['result']);
        self::assertArrayNotHasKey('url', $GLOBALS['derma_vault_test_audit_rows'][0]);
    }
}
