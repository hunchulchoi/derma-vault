<?php

declare(strict_types=1);

namespace DermaVault\Tests\Integration;

use DermaVault\Audit\AuditLogger;
use DermaVault\Membership\AdminMemberPage;
use DermaVault\Membership\RegistrationService;
use PHPUnit\Framework\TestCase;

final class MembershipApprovalTest extends TestCase
{
    private RegistrationService $service;

    protected function setUp(): void
    {
        derma_vault_test_reset();
        $this->service = new RegistrationService(new AuditLogger());
    }

    public function testApprovalChangesStatusAndRecordsAuditDetails(): void
    {
        $memberId = $this->service->register($this->validInput());

        $this->service->approve($memberId, 99);

        self::assertSame('approved', get_user_meta($memberId, 'derma_membership_status', true));
        self::assertSame('pending', $GLOBALS['derma_vault_test_audit_rows'][0]['before_status']);
        self::assertSame('approved', $GLOBALS['derma_vault_test_audit_rows'][0]['after_status']);
        self::assertSame(99, $GLOBALS['derma_vault_test_audit_rows'][0]['admin_id']);
        self::assertNotEmpty($GLOBALS['derma_vault_test_audit_rows'][0]['created_at']);
    }

    public function testRejectionStoresReasonAndAuditDetails(): void
    {
        $memberId = $this->service->register($this->validInput());

        $this->service->reject($memberId, 99, 'Evidence was incomplete');

        self::assertSame('rejected', get_user_meta($memberId, 'derma_membership_status', true));
        self::assertSame('Evidence was incomplete', get_user_meta($memberId, 'derma_membership_rejection_reason', true));
        self::assertSame('rejected', $GLOBALS['derma_vault_test_audit_rows'][0]['after_status']);
    }

    public function testUnauthorizedAdminRequestIsRejectedBeforeChangingMemberStatus(): void
    {
        $memberId = $this->service->register($this->validInput());
        $GLOBALS['derma_vault_test_can_manage_options'] = false;
        $page = new AdminMemberPage($this->service);

        try {
            $page->approve($memberId, 'valid-nonce');
            self::fail('An unauthorized request must be rejected.');
        } catch (\DermaVaultTestStop) {
        }

        self::assertSame('pending', get_user_meta($memberId, 'derma_membership_status', true));
    }

    public function testAdminActionUsesAuthenticatedAdministratorForAuditAttribution(): void
    {
        $memberId = $this->service->register($this->validInput());
        $page = new AdminMemberPage($this->service);
        $GLOBALS['derma_vault_test_current_user_id'] = 88;

        $page->approve($memberId, 'valid-nonce');

        self::assertSame(88, $GLOBALS['derma_vault_test_audit_rows'][0]['admin_id']);
    }

    public function testApprovalWorkflowRejectsTransitionsFromNonPendingStatuses(): void
    {
        $approvedMemberId = $this->service->register($this->validInput());
        $this->service->approve($approvedMemberId, 99);

        try {
            $this->service->reject($approvedMemberId, 99, 'Late evidence');
            self::fail('Approved members must not be rejected by the initial review workflow.');
        } catch (\InvalidArgumentException) {
        }

        $rejectedMemberId = $this->service->register($this->validInput());
        $this->service->reject($rejectedMemberId, 99, 'Evidence was incomplete');

        try {
            $this->service->approve($rejectedMemberId, 99);
            self::fail('Rejected members must not be approved by the initial review workflow.');
        } catch (\InvalidArgumentException) {
        }

        self::assertSame('approved', get_user_meta($approvedMemberId, 'derma_membership_status', true));
        self::assertSame('rejected', get_user_meta($rejectedMemberId, 'derma_membership_status', true));
        self::assertSame('Evidence was incomplete', get_user_meta($rejectedMemberId, 'derma_membership_rejection_reason', true));
        self::assertCount(2, $GLOBALS['derma_vault_test_audit_rows']);
    }

    public function testAuditPersistenceFailureDoesNotCompleteApproval(): void
    {
        $memberId = $this->service->register($this->validInput());
        $GLOBALS['derma_vault_test_audit_insert_succeeds'] = false;

        $this->expectException(\RuntimeException::class);

        try {
            $this->service->approve($memberId, 99);
        } finally {
            self::assertSame('pending', get_user_meta($memberId, 'derma_membership_status', true));
        }
    }

    /** @return array<string, mixed> */
    private function validInput(): array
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
