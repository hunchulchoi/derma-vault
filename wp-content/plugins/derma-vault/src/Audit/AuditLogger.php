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
                'created_at' => gmdate('Y-m-d H:i:s'),
            ],
        );

        if ($written !== true) {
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
                'created_at' => gmdate('Y-m-d H:i:s'),
            ],
        );

        if ($written !== true) {
            throw new RuntimeException('Unable to write membership audit log.');
        }
    }
}
