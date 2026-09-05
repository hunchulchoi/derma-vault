<?php

declare(strict_types=1);

namespace DermaVault\Tests\Unit\Database;

use DermaVault\Database\Migrations;
use PHPUnit\Framework\TestCase;

final class MigrationsTest extends TestCase
{
    protected function setUp(): void
    {
        derma_vault_test_reset();
    }

    public function testMigrationIsRepeatableAndPersistsItsSchemaVersion(): void
    {
        $migration = new Migrations();

        $migration->migrate();
        $migration->migrate();

        self::assertCount(2, $GLOBALS['derma_vault_test_dbdelta_sql']);
        self::assertStringContainsString('wp_derma_vault_audit_log', $GLOBALS['derma_vault_test_dbdelta_sql'][0]);
        self::assertStringContainsString('ip_hash varchar(64) NULL', $GLOBALS['derma_vault_test_dbdelta_sql'][0]);
        self::assertStringContainsString('user_agent varchar(255) NULL', $GLOBALS['derma_vault_test_dbdelta_sql'][0]);
        self::assertSame('3', $GLOBALS['derma_vault_test_options']['derma_vault_audit_schema_version']);
    }
}
