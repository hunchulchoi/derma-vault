<?php

declare(strict_types=1);

namespace DermaVault\Tests\Integration;

use DermaVault\Membership\AdminMemberPage;
use DermaVault\Membership\RegistrationService;
use PHPUnit\Framework\TestCase;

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
    }
}
