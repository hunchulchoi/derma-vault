<?php

declare(strict_types=1);

namespace DermaVault\Tests\Integration;

use PHPUnit\Framework\TestCase;

final class AuditLogTest extends TestCase
{
    protected function setUp(): void
    {
        derma_vault_test_reset();
    }

    public function test_admin_audit_page_is_available(): void
    {
        self::assertTrue(class_exists(\DermaVault\Audit\AdminAuditPage::class));
    }

    public function test_audit_context_masks_signed_urls_and_full_ip_hashes(): void
    {
        $page = new \DermaVault\Audit\AdminAuditPage();
        $html = $page->renderRows([[
            'actor_id' => 9,
            'action' => 'protected_material_access',
            'object_type' => 'material',
            'object_id' => 15,
            'result' => 'allowed',
            'ip_hash' => '0123456789abcdef0123456789abcdef',
            'user_agent' => 'curl/8.0 https://storage.example/private?X-Amz-Signature=secret',
            'created_at' => '2026-09-05 12:00:00',
        ]]);

        self::assertStringContainsString('0123456789ab…', $html);
        self::assertStringContainsString('sha256:', $html);
        self::assertStringNotContainsString('X-Amz-Signature', $html);
        self::assertStringNotContainsString('0123456789abcdef0123456789abcdef', $html);
    }

    public function test_non_administrator_cannot_render_audit_page(): void
    {
        $GLOBALS['derma_vault_test_can_manage_options'] = false;
        $this->expectException(\DermaVaultTestStop::class);

        (new \DermaVault\Audit\AdminAuditPage())->render();
    }
}
