<?php

declare(strict_types=1);

namespace DermaVault\Audit;

use RuntimeException;

final class AuditLogger
{
    public function logProtectedMaterialAccess(int $userId, int $materialId, string $result): void
    {
        global $wpdb;

        $written = $wpdb->insert(
            $wpdb->prefix . 'derma_vault_audit_log',
            [
                'user_id' => $userId,
                'admin_id' => 0,
                'before_status' => '',
                'after_status' => '',
                'reason' => null,
                'event_type' => 'protected_material_access',
                'material_id' => $materialId,
                'result' => $result,
                ...$this->requestContext(),
                'created_at' => gmdate('Y-m-d H:i:s'),
            ],
        );

        if ($written === false) {
            throw new RuntimeException('Unable to write protected material audit log.');
        }
    }

    public function logMembershipChange(
        int $userId,
        int $adminId,
        string $beforeStatus,
        string $afterStatus,
        ?string $reason = null,
    ): void {
        global $wpdb;

        $written = $wpdb->insert(
            $wpdb->prefix . 'derma_vault_audit_log',
            [
                'user_id' => $userId,
                'admin_id' => $adminId,
                'before_status' => $beforeStatus,
                'after_status' => $afterStatus,
                'reason' => $reason,
                ...$this->requestContext(),
                'created_at' => gmdate('Y-m-d H:i:s'),
            ],
        );

        if ($written === false) {
            throw new RuntimeException('Unable to write membership audit log.');
        }
    }

    public function logEvidenceAccess(int $userId, int $adminId, string $result): void
    {
        global $wpdb;

        $written = $wpdb->insert(
            $wpdb->prefix . 'derma_vault_audit_log',
            [
                'user_id' => $userId,
                'admin_id' => $adminId,
                'before_status' => '',
                'after_status' => '',
                'reason' => null,
                'event_type' => 'registration_evidence_access',
                'material_id' => null,
                'result' => $result,
                ...$this->requestContext(),
                'created_at' => gmdate('Y-m-d H:i:s'),
            ],
        );

        if ($written === false) {
            throw new RuntimeException('Unable to write registration evidence audit log.');
        }
    }

    /** @return array{ip_hash: ?string, user_agent: ?string} */
    private function requestContext(): array
    {
        $remoteAddress = isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : '';
        $userAgent = isset($_SERVER['HTTP_USER_AGENT']) ? (string) $_SERVER['HTTP_USER_AGENT'] : '';

        return [
            'ip_hash' => $remoteAddress === '' ? null : hash_hmac('sha256', $remoteAddress, wp_salt('auth')),
            'user_agent' => $userAgent === '' ? null : substr(sanitize_text_field($userAgent), 0, 255),
        ];
    }
}
