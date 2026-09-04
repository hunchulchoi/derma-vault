<?php

declare(strict_types=1);

namespace DermaVault\Audit;

final class AuditLogger
{
    public function logMembershipChange(
        int $userId,
        int $adminId,
        string $beforeStatus,
        string $afterStatus,
        ?string $reason = null,
    ): void {
        global $wpdb;

        $wpdb->insert(
            $wpdb->prefix . 'derma_vault_audit_log',
            [
                'user_id' => $userId,
                'admin_id' => $adminId,
                'before_status' => $beforeStatus,
                'after_status' => $afterStatus,
                'reason' => $reason,
                'created_at' => gmdate('Y-m-d H:i:s'),
            ],
        );
    }
}
