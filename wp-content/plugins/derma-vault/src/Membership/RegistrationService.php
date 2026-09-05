<?php

declare(strict_types=1);

namespace DermaVault\Membership;

use DermaVault\Audit\AuditLogger;
use DermaVault\Security\IdentifierCipher;
use DermaVault\Storage\EvidenceRetention;
use DermaVault\Storage\S3ObjectStorage;
use InvalidArgumentException;
use RuntimeException;

final class RegistrationService
{
    public function __construct(
        private readonly AuditLogger $auditLogger = new AuditLogger(),
        private readonly IdentifierCipher $identifierCipher = new IdentifierCipher(),
    ) {
    }

    /** @param array<string, mixed> $input */
    public function register(array $input): int
    {
        $phone = $this->validateRegistration($input);

        $email = (string) $input['email'];
        $userId = wp_insert_user([
            'user_login' => $email,
            'user_email' => $email,
            'user_pass' => (string) $input['password'],
            'display_name' => sanitize_text_field((string) $input['name']),
            'role' => 'subscriber',
        ]);

        if (is_wp_error($userId)) {
            throw new InvalidArgumentException('Unable to register member.');
        }

        $this->storeMeta($userId, 'derma_membership_status', Status::Pending->value);
        $this->storeMeta($userId, 'derma_hospital', sanitize_text_field((string) $input['hospital']));
        $this->storeMeta($userId, 'derma_phone', $phone);
        $this->storeMeta(
            $userId,
            'derma_identifier_type',
            sanitize_text_field((string) $input['identifier_type']),
        );
        $this->storeMeta(
            $userId,
            'derma_identifier_ciphertext',
            $this->identifierCipher->encrypt((string) $input['identifier']),
        );
        $this->storeMeta(
            $userId,
            'derma_evidence_object_key',
            sanitize_text_field((string) $input['evidence_object_key']),
        );
        $this->storeMeta($userId, 'derma_evidence_delete_after', EvidenceRetention::deadlineFromNow());
        $this->storeMeta($userId, 'derma_privacy_consent', '1');

        return $userId;
    }

    public function approve(int $userId, int $adminId): void
    {
        $this->changeStatus($userId, $adminId, Status::Approved);
    }

    public function reject(int $userId, int $adminId, string $reason): void
    {
        if (trim($reason) === '') {
            throw new InvalidArgumentException('A rejection reason is required.');
        }

        $this->changeStatus($userId, $adminId, Status::Rejected, sanitize_text_field($reason));
    }

    private function changeStatus(int $userId, int $adminId, Status $nextStatus, ?string $reason = null): void
    {
        $beforeStatus = (string) get_user_meta($userId, 'derma_membership_status', true);

        if ($beforeStatus !== Status::Pending->value) {
            throw new InvalidArgumentException('Only pending members can be reviewed.');
        }

        $this->auditLogger->logMembershipChange(
            $userId,
            $adminId,
            $beforeStatus,
            $nextStatus->value,
            $reason,
        );

        $this->storeMeta($userId, 'derma_membership_status', $nextStatus->value);

        if ($reason !== null) {
            $this->storeMeta($userId, 'derma_membership_rejection_reason', $reason);
        }
    }

    /**
     * @param array<string, mixed> $input
     * @return string Normalized Korean mobile number.
     */
    private function validateRegistration(array $input): string
    {
        $requiredFields = [
            'name',
            'hospital',
            'email',
            'phone',
            'password',
            'identifier_type',
            'identifier',
            'evidence_object_key',
        ];

        foreach ($requiredFields as $field) {
            if (! isset($input[$field]) || trim((string) $input[$field]) === '') {
                throw new InvalidArgumentException('Missing required registration field.');
            }
        }

        if (! is_email((string) $input['email'])) {
            throw new InvalidArgumentException('A valid email address is required.');
        }

        if (strlen((string) $input['password']) < 8) {
            throw new InvalidArgumentException('A password of at least 8 characters is required.');
        }

        $rawPhone = (string) $input['phone'];

        if (preg_match('/^[0-9\s()\-]+$/', $rawPhone) !== 1) {
            throw new InvalidArgumentException('A valid Korean mobile phone number is required.');
        }

        $phone = preg_replace('/[\s()\-]/', '', $rawPhone);

        if ($phone === null || preg_match('/^01[016789][0-9]{7,8}$/', $phone) !== 1) {
            throw new InvalidArgumentException('A valid Korean mobile phone number is required.');
        }

        $identifierType = sanitize_text_field((string) $input['identifier_type']);
        if (! in_array($identifierType, ['business_registration', 'medical_license'], true)) {
            throw new InvalidArgumentException('Unsupported identifier type.');
        }

        if (! isset($input['privacy_consent']) || ! in_array($input['privacy_consent'], [true, '1', 1], true)) {
            throw new InvalidArgumentException('Privacy consent is required.');
        }

        if (! S3ObjectStorage::isEvidenceKey((string) $input['evidence_object_key'])) {
            throw new InvalidArgumentException('A generated private evidence key is required.');
        }

        return $phone;
    }

    private function storeMeta(int $userId, string $key, string $value): void
    {
        if (update_user_meta($userId, $key, $value) === false) {
            throw new RuntimeException('Unable to persist member metadata.');
        }
    }
}
