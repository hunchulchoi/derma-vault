<?php

declare(strict_types=1);

namespace DermaVault\Database;

final class Migrations
{
    private const SCHEMA_VERSION = '3';

    public function upgradeIfNeeded(): void
    {
        $installedVersion = (string) get_option('derma_vault_audit_schema_version', '0');

        if (version_compare($installedVersion, self::SCHEMA_VERSION, '<')) {
            $this->migrate();
        }
    }

    public function migrate(): void
    {
        global $wpdb;

        if (! function_exists('dbDelta')) {
            require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        }

        $table = $wpdb->prefix . 'derma_vault_audit_log';
        $collation = $wpdb->get_charset_collate();
        dbDelta(
            "CREATE TABLE {$table} (
                id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
                user_id bigint(20) unsigned NOT NULL,
                admin_id bigint(20) unsigned NOT NULL,
                before_status varchar(20) NOT NULL,
                after_status varchar(20) NOT NULL,
                reason text NULL,
                event_type varchar(40) NOT NULL DEFAULT 'membership_change',
                material_id bigint(20) unsigned NULL,
                result varchar(40) NULL,
                ip_hash varchar(64) NULL,
                user_agent varchar(255) NULL,
                created_at datetime NOT NULL,
                PRIMARY KEY  (id),
                KEY user_id (user_id),
                KEY material_id (material_id)
            ) {$collation};",
        );
        update_option('derma_vault_audit_schema_version', self::SCHEMA_VERSION);
    }
}
