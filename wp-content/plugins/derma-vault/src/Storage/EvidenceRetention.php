<?php

declare(strict_types=1);

namespace DermaVault\Storage;

final class EvidenceRetention
{
    public const CRON_HOOK = 'derma_vault_delete_expired_evidence';

    public function __construct(private readonly ObjectStorage $storage)
    {
    }

    public function schedule(): void
    {
        if (! wp_next_scheduled(self::CRON_HOOK)) {
            wp_schedule_event(time() + DAY_IN_SECONDS, 'daily', self::CRON_HOOK);
        }
    }

    public function deleteExpiredEvidence(): void
    {
        $users = new \WP_User_Query([
            'meta_key' => 'derma_evidence_delete_after',
            'meta_value' => gmdate('c'),
            'meta_compare' => '<=',
            'fields' => 'ID',
        ]);

        foreach ($users->get_results() as $userId) {
            $key = (string) get_user_meta((int) $userId, 'derma_evidence_object_key', true);
            if (str_starts_with($key, 'evidence/')) {
                $this->storage->delete($key);
            }
            delete_user_meta((int) $userId, 'derma_evidence_object_key');
            delete_user_meta((int) $userId, 'derma_evidence_delete_after');
        }
    }
}
