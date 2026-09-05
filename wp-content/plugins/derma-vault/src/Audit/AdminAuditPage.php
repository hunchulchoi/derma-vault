<?php

declare(strict_types=1);

namespace DermaVault\Audit;

use RuntimeException;

/** Read-only, capability-gated audit log screen for WordPress administrators. */
final class AdminAuditPage
{
    public function __construct(private readonly int $perPage = 25)
    {
        if ($perPage < 1 || $perPage > 100) {
            throw new RuntimeException('Audit page size must be between 1 and 100.');
        }
    }

    public function register(): void
    {
        add_action('admin_menu', function (): void {
            add_menu_page(
                'Derma Vault Audit Log',
                'Derma Vault Audit',
                'manage_options',
                'derma-vault-audit',
                [$this, 'render'],
                'dashicons-shield-alt',
                58,
            );
        });
    }

    public function render(): void
    {
        if (! current_user_can('manage_options')) {
            wp_die('You are not allowed to view the audit log.');
        }

        $page = max(1, absint($_GET['paged'] ?? 1));
        $total = $this->countRows();
        $rows = $this->fetchRows(($page - 1) * $this->perPage);
        $pageCount = max(1, (int) ceil($total / $this->perPage));

        echo '<div class="wrap"><h1>Derma Vault Audit Log</h1>';
        echo '<p>Context is deliberately masked. This screen never displays '
            . 'rejection reasons, signed URLs, identifiers, or raw IP addresses.</p>';
        echo $this->renderRows($rows);
        echo $this->renderPagination($page, $pageCount);
        echo '</div>';
    }

    /**
     * @param list<array<string, mixed>> $rows
     */
    public function renderRows(array $rows): string
    {
        $html = '<table class="widefat fixed striped"><thead><tr>';
        $html .= '<th>Time (UTC)</th><th>Actor</th><th>Action</th><th>Object</th>';
        $html .= '<th>Result</th><th>IP hash</th><th>User agent</th>';
        $html .= '</tr></thead><tbody>';

        if ($rows === []) {
            return $html . '<tr><td colspan="7">No audit entries found.</td></tr></tbody></table>';
        }

        foreach ($rows as $row) {
            $object = trim((string) ($row['object_type'] ?? 'object')) . ' #' . (int) ($row['object_id'] ?? 0);
            $html .= '<tr>';
            $html .= '<td>' . esc_html((string) ($row['created_at'] ?? '')) . '</td>';
            $html .= '<td>#' . (int) ($row['actor_id'] ?? 0) . '</td>';
            $html .= '<td>' . esc_html((string) ($row['action'] ?? '')) . '</td>';
            $html .= '<td>' . esc_html($object) . '</td>';
            $html .= '<td>' . esc_html((string) ($row['result'] ?? '')) . '</td>';
            $html .= '<td>' . esc_html(self::maskIpHash((string) ($row['ip_hash'] ?? ''))) . '</td>';
            $html .= '<td>' . esc_html(self::maskUserAgent((string) ($row['user_agent'] ?? ''))) . '</td>';
            $html .= '</tr>';
        }

        return $html . '</tbody></table>';
    }

    public static function maskIpHash(string $hash): string
    {
        if ($hash === '') {
            return '—';
        }

        return substr($hash, 0, 12) . '…';
    }

    public static function maskUserAgent(string $userAgent): string
    {
        if ($userAgent === '') {
            return '—';
        }

        return 'sha256:' . substr(hash('sha256', $userAgent), 0, 12);
    }

    /** @return list<array<string, mixed>> */
    private function fetchRows(int $offset): array
    {
        global $wpdb;

        $fields = $this->fieldsForAvailableColumns($this->availableColumns());
        $table = $wpdb->prefix . 'derma_vault_audit_log';
        $sql = $wpdb->prepare(
            'SELECT ' . implode(', ', $fields) . " FROM {$table} ORDER BY id DESC LIMIT %d OFFSET %d",
            $this->perPage,
            $offset,
        );
        $rows = $wpdb->get_results($sql, ARRAY_A);

        return is_array($rows) ? $rows : [];
    }

    private function countRows(): int
    {
        global $wpdb;

        return (int) $wpdb->get_var('SELECT COUNT(*) FROM ' . $wpdb->prefix . 'derma_vault_audit_log');
    }

    /** @return list<string> */
    private function availableColumns(): array
    {
        global $wpdb;

        $columns = $wpdb->get_col('SHOW COLUMNS FROM ' . $wpdb->prefix . 'derma_vault_audit_log', 0);

        return array_values(array_filter($columns, 'is_string'));
    }

    /** @param list<string> $columns
     *  @return list<string>
     */
    private function fieldsForAvailableColumns(array $columns): array
    {
        $has = array_fill_keys($columns, true);
        $field = static fn (string $name): string => isset($has[$name]) ? $name : 'NULL';
        $actor = isset($has['actor_id'])
            ? 'actor_id'
            : (isset($has['admin_id'], $has['user_id'])
                ? 'CASE WHEN admin_id > 0 THEN admin_id ELSE user_id END'
                : $field('user_id'));
        $action = isset($has['action']) ? 'action' : $field('event_type');
        $objectType = isset($has['object_type'])
            ? 'object_type'
            : (isset($has['material_id'])
                ? "CASE WHEN material_id IS NULL THEN 'member' ELSE 'material' END"
                : "'object'");
        $objectId = isset($has['object_id'])
            ? 'object_id'
            : (isset($has['material_id'], $has['user_id'])
                ? 'COALESCE(material_id, user_id)'
                : $field('user_id'));

        return [
            $actor . ' AS actor_id',
            $action . ' AS action',
            $objectType . ' AS object_type',
            $objectId . ' AS object_id',
            $field('result') . ' AS result',
            $field('ip_hash') . ' AS ip_hash',
            $field('user_agent') . ' AS user_agent',
            $field('created_at') . ' AS created_at',
        ];
    }

    private function renderPagination(int $page, int $pageCount): string
    {
        if ($pageCount === 1) {
            return '';
        }

        $html = '<p class="tablenav-pages">Page ' . $page . ' of ' . $pageCount . ': ';
        if ($page > 1) {
            $url = admin_url('admin.php?page=derma-vault-audit&paged=' . ($page - 1));
            $html .= '<a href="' . esc_url($url) . '">Previous</a> ';
        }
        if ($page < $pageCount) {
            $url = admin_url('admin.php?page=derma-vault-audit&paged=' . ($page + 1));
            $html .= '<a href="' . esc_url($url) . '">Next</a>';
        }

        return $html . '</p>';
    }
}
