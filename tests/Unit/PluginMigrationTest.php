<?php

declare(strict_types=1);

namespace DermaVault\Tests\Unit;

use DermaVault\Plugin;
use PHPUnit\Framework\TestCase;

final class PluginMigrationTest extends TestCase
{
    protected function setUp(): void
    {
        derma_vault_test_reset();
        update_option('derma_vault_audit_schema_version', '1');
    }

    public function testBootUpgradesAnExistingAuditSchemaOnce(): void
    {
        Plugin::boot();
        Plugin::boot();

        self::assertSame('3', get_option('derma_vault_audit_schema_version'));
        self::assertCount(1, $GLOBALS['derma_vault_test_dbdelta_sql']);
        self::assertStringContainsString('event_type', $GLOBALS['derma_vault_test_dbdelta_sql'][0]);
    }
}
