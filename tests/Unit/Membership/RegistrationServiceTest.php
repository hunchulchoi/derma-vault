<?php

declare(strict_types=1);

namespace DermaVault\Tests\Unit\Membership;

use DermaVault\Plugin;
use DermaVault\Membership\RegistrationService;
use PHPUnit\Framework\TestCase;

final class RegistrationServiceTest extends TestCase
{
    private RegistrationService $service;

    protected function setUp(): void
    {
        derma_vault_test_reset();
        $this->service = new RegistrationService();
    }

    public function testRegistrationIsPendingAndIdentifierIsNotPlaintext(): void
    {
        $id = $this->service->register($this->validInput(['identifier' => 'MED-12345']));

        self::assertSame('pending', get_user_meta($id, 'derma_membership_status', true));
        self::assertNotSame('MED-12345', get_user_meta($id, 'derma_identifier_ciphertext', true));
    }

    public function testRegistrationSetsEvidenceDeletionDeadline(): void
    {
        $id = $this->service->register($this->validInput());
        $deadline = (string) get_user_meta($id, 'derma_evidence_delete_after', true);

        self::assertNotSame('', $deadline);
        self::assertGreaterThan(time() + (29 * 86400), strtotime($deadline));
        self::assertLessThanOrEqual(time() + (31 * 86400), strtotime($deadline));
    }

    public function testRegistrationFailsClosedWhenWordPressCannotPersistMemberMetadata(): void
    {
        $GLOBALS['derma_vault_test_user_meta_update_succeeds'] = false;

        $this->expectException(\RuntimeException::class);
        $this->service->register($this->validInput());
    }

    public function testRegistrationRejectsMissingPrivacyConsent(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->service->register($this->validInput(['privacy_consent' => false]));
    }

    public function testRegistrationRequiresAndForwardsTheSuppliedPasswordToWordPress(): void
    {
        $id = $this->service->register($this->validInput(['password' => 'Correct-Horse-1']));

        self::assertSame('Correct-Horse-1', $GLOBALS['derma_vault_test_users'][$id]['user_pass']);

        $this->expectException(\InvalidArgumentException::class);
        $this->service->register($this->validInput(['password' => '']));
    }

    public function testRegistrationNormalizesKoreanMobilePhoneBeforePersisting(): void
    {
        $id = $this->service->register($this->validInput(['phone' => '010 1234 5678']));

        self::assertSame('01012345678', get_user_meta($id, 'derma_phone', true));
    }

    public function testRegistrationRejectsMalformedPhone(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->service->register($this->validInput(['phone' => 'not-a-phone']));
    }

    public function testRegistrationRejectsPhoneContainingAlphabeticCharacters(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->service->register($this->validInput(['phone' => '010abc12345678']));
    }

    public function testRegistrationRejectsUnsupportedIdentifierType(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->service->register($this->validInput(['identifier_type' => 'unverified-type']));
    }

    public function testRegistrationAcceptsBothApprovedIdentifierTypes(): void
    {
        $businessId = $this->service->register($this->validInput([
            'identifier_type' => 'business_registration',
            'identifier' => '123-45-67890',
        ]));
        $licenseId = $this->service->register($this->validInput([
            'identifier_type' => 'medical_license',
        ]));

        self::assertSame('business_registration', get_user_meta($businessId, 'derma_identifier_type', true));
        self::assertSame('medical_license', get_user_meta($licenseId, 'derma_identifier_type', true));
    }

    public function testRegistrationRejectsEvidenceKeyOutsidePrivateUuidNamespace(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->service->register($this->validInput(['evidence_object_key' => 'evidence/member-1.pdf']));
    }

    public function testRegistrationRouteRequiresAValidRestNonce(): void
    {
        Plugin::boot();
        $route = $GLOBALS['derma_vault_test_routes']['derma-vault/v1/register'];

        self::assertTrue(($route['permission_callback'])(new \DermaVaultTestRequest('valid-nonce')));
        $GLOBALS['derma_vault_test_nonce_valid'] = false;
        self::assertFalse(($route['permission_callback'])(new \DermaVaultTestRequest('valid-nonce')));
    }

    public function testLegacyJsonRegistrationRouteCannotCreateAnAccountFromACallerSuppliedEvidenceKey(): void
    {
        Plugin::boot();
        $route = $GLOBALS['derma_vault_test_routes']['derma-vault/v1/register'];

        self::assertSame(['error' => 'Use the registration form.'], ($route['callback'])(new \DermaVaultTestRequest('valid-nonce')));
        self::assertSame([], $GLOBALS['derma_vault_test_users']);
    }

    public function testProtectedMaterialRouteRequiresAuthenticatedWordPressUser(): void
    {
        Plugin::boot();
        $route = $GLOBALS['derma_vault_test_routes']['derma-vault/v1/materials/(?P<id>\\d+)/view'];

        $GLOBALS['derma_vault_test_current_user_id'] = 0;
        self::assertFalse(($route['permission_callback'])());

        $GLOBALS['derma_vault_test_current_user_id'] = 9;
        self::assertTrue(($route['permission_callback'])());
    }

    /**
     * @param array<string, mixed> $overrides
     * @return array<string, mixed>
     */
    private function validInput(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Dr Kim',
            'hospital' => 'Derma Clinic',
            'email' => 'dr.kim@example.test',
            'phone' => '010-1234-5678',
            'password' => 'Correct-Horse-1',
            'identifier_type' => 'medical_license',
            'identifier' => 'MED-00001',
            'evidence_object_key' => 'evidence/00000000-0000-4000-8000-000000000001',
            'privacy_consent' => true,
        ], $overrides);
    }
}
