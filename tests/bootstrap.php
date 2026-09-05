<?php

declare(strict_types=1);

$autoload = dirname(__DIR__) . '/vendor/autoload.php';

if (! is_file($autoload)) {
    throw new RuntimeException('Run composer install before executing the test suite.');
}

require $autoload;

if (! defined('DAY_IN_SECONDS')) {
    define('DAY_IN_SECONDS', 86400);
}

final class DermaVaultTestStop extends RuntimeException
{
}

final class DermaVaultTestWpdb
{
    public string $prefix = 'wp_';

    /** @param array<string, mixed> $data */
    public function insert(string $table, array $data): bool
    {
        if ($GLOBALS['derma_vault_test_audit_insert_succeeds'] === false) {
            return false;
        }

        $GLOBALS['derma_vault_test_audit_rows'][] = $data;

        return true;
    }

    public function get_charset_collate(): string
    {
        return 'DEFAULT CHARSET=utf8mb4';
    }
}

final class DermaVaultTestRequest
{
    public function __construct(private readonly string $nonce)
    {
    }

    public function get_header(string $name): string
    {
        return $name === 'X-WP-Nonce' ? $this->nonce : '';
    }
}

final class WP_User_Query
{
    /** @var list<int> */
    private array $results = [];

    /** @param array<string, string> $arguments */
    public function __construct(array $arguments)
    {
        foreach ($GLOBALS['derma_vault_test_meta'] as $userId => $meta) {
            $value = $meta[$arguments['meta_key']] ?? null;
            if ($value !== null && $arguments['meta_compare'] === '<=' && $value <= $arguments['meta_value']) {
                $this->results[] = $userId;
            }
        }
    }

    /** @return list<int> */
    public function get_results(): array
    {
        return $this->results;
    }
}

$GLOBALS['derma_vault_test_users'] = [];
$GLOBALS['derma_vault_test_meta'] = [];
$GLOBALS['derma_vault_test_next_user_id'] = 1;
$GLOBALS['derma_vault_test_can_manage_options'] = true;
$GLOBALS['derma_vault_test_nonce_valid'] = true;
$GLOBALS['derma_vault_test_audit_rows'] = [];
$GLOBALS['derma_vault_test_options'] = [];
$GLOBALS['derma_vault_test_routes'] = [];
$GLOBALS['derma_vault_test_current_user_id'] = 99;
$GLOBALS['derma_vault_test_audit_insert_succeeds'] = true;
$GLOBALS['derma_vault_test_dbdelta_sql'] = [];
$GLOBALS['derma_vault_test_post_types'] = [];
$GLOBALS['derma_vault_test_taxonomies'] = [];
$GLOBALS['derma_vault_test_post_meta'] = [];
$GLOBALS['derma_vault_test_posts'] = [];
$GLOBALS['derma_vault_test_filters'] = [];
$GLOBALS['derma_vault_test_terms'] = [];
$GLOBALS['derma_vault_test_actions'] = [];
$GLOBALS['wpdb'] = new DermaVaultTestWpdb();

function derma_vault_test_reset(): void
{
    $GLOBALS['derma_vault_test_users'] = [];
    $GLOBALS['derma_vault_test_meta'] = [];
    $GLOBALS['derma_vault_test_next_user_id'] = 1;
    $GLOBALS['derma_vault_test_can_manage_options'] = true;
    $GLOBALS['derma_vault_test_nonce_valid'] = true;
    $GLOBALS['derma_vault_test_audit_rows'] = [];
    $GLOBALS['derma_vault_test_options'] = [];
    $GLOBALS['derma_vault_test_routes'] = [];
    $GLOBALS['derma_vault_test_current_user_id'] = 99;
    $GLOBALS['derma_vault_test_audit_insert_succeeds'] = true;
    $GLOBALS['derma_vault_test_dbdelta_sql'] = [];
    $GLOBALS['derma_vault_test_post_types'] = [];
    $GLOBALS['derma_vault_test_taxonomies'] = [];
    $GLOBALS['derma_vault_test_post_meta'] = [];
    $GLOBALS['derma_vault_test_posts'] = [];
    $GLOBALS['derma_vault_test_filters'] = [];
    $GLOBALS['derma_vault_test_terms'] = [];
    $GLOBALS['derma_vault_test_actions'] = [];
}

function register_rest_route(string $namespace, string $route, array $args): bool
{
    $GLOBALS['derma_vault_test_routes'][$namespace . $route] = $args;

    return true;
}

function add_action(string $hook, callable $callback): void
{
    $GLOBALS['derma_vault_test_actions'][$hook][] = $callback;
    if ($hook === 'rest_api_init') {
        $callback();
    }
}

function derma_vault_test_do_action(string $hook, mixed ...$arguments): void
{
    foreach ($GLOBALS['derma_vault_test_actions'][$hook] ?? [] as $callback) {
        $callback(...$arguments);
    }
}

function wp_trash_post(int $postId): int
{
    derma_vault_test_do_action('wp_trash_post', $postId);

    return $postId;
}

function add_filter(string $hook, callable $callback): void
{
    $GLOBALS['derma_vault_test_filters'][$hook][] = $callback;
}

function register_post_type(string $postType, array $args): bool
{
    $GLOBALS['derma_vault_test_post_types'][$postType] = $args;

    return true;
}

function register_taxonomy(string $taxonomy, array|string $objectType, array $args): bool
{
    $GLOBALS['derma_vault_test_taxonomies'][$taxonomy] = ['object_type' => (array) $objectType, 'args' => $args];

    return true;
}

function wp_insert_user(array $userdata): int
{
    $userId = $GLOBALS['derma_vault_test_next_user_id']++;
    $GLOBALS['derma_vault_test_users'][$userId] = $userdata;

    return $userId;
}

function is_wp_error(mixed $thing): bool
{
    return false;
}

function update_user_meta(int $userId, string $key, mixed $value): bool
{
    $GLOBALS['derma_vault_test_meta'][$userId][$key] = $value;

    return true;
}

function get_user_meta(int $userId, string $key, bool $single = false): mixed
{
    return $GLOBALS['derma_vault_test_meta'][$userId][$key] ?? '';
}

function delete_user_meta(int $userId, string $key): bool
{
    unset($GLOBALS['derma_vault_test_meta'][$userId][$key]);

    return true;
}

function is_email(string $email): bool
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function sanitize_text_field(string $value): string
{
    return trim(strip_tags((string) preg_replace('#<(script|style)\b[^>]*>.*?</\1>#is', '', $value)));
}

function wp_salt(string $scheme = 'auth'): string
{
    return 'derma-vault-test-salt-' . $scheme;
}

function current_user_can(string $capability): bool
{
    return in_array($capability, ['manage_options', 'edit_post'], true)
        && $GLOBALS['derma_vault_test_can_manage_options'];
}

function get_current_user_id(): int
{
    return $GLOBALS['derma_vault_test_current_user_id'];
}

function is_user_logged_in(): bool
{
    return get_current_user_id() > 0;
}

function wp_verify_nonce(string $nonce, string $action): bool
{
    return in_array($action, ['derma-vault-member-action', 'derma-vault-content-save', 'wp_rest'], true)
        && $GLOBALS['derma_vault_test_nonce_valid'];
}

function sanitize_key(string $value): string
{
    return strtolower((string) preg_replace('/[^a-z0-9_\-]/', '', $value));
}

function sanitize_textarea_field(string $value): string
{
    return trim(strip_tags($value));
}

function sanitize_mime_type(string $value): string
{
    return sanitize_key(str_replace('/', '_', $value));
}

function wp_unslash(string $value): string
{
    return stripslashes($value);
}

function update_post_meta(int $postId, string $key, mixed $value): bool
{
    $GLOBALS['derma_vault_test_post_meta'][$postId][$key] = $value;

    return true;
}

function get_post_meta(int $postId, string $key, bool $single = false): mixed
{
    return $GLOBALS['derma_vault_test_post_meta'][$postId][$key] ?? '';
}

function delete_post_meta(int $postId, string $key): bool
{
    unset($GLOBALS['derma_vault_test_post_meta'][$postId][$key]);

    return true;
}

function get_post_type(int $postId): string
{
    return $GLOBALS['derma_vault_test_posts'][$postId]['post_type'] ?? '';
}

function wp_is_post_revision(int $postId): bool
{
    return false;
}

/** @return list<string> */
function wp_get_post_terms(int $postId, string $taxonomy, array $args = []): array
{
    return $GLOBALS['derma_vault_test_terms'][$postId][$taxonomy] ?? [];
}

function wp_die(string $message = ''): never
{
    throw new DermaVaultTestStop($message);
}

function dbDelta(string $sql): array
{
    $GLOBALS['derma_vault_test_dbdelta_sql'][] = $sql;

    return [];
}

function update_option(string $option, mixed $value): bool
{
    $GLOBALS['derma_vault_test_options'][$option] = $value;

    return true;
}

function get_option(string $option, mixed $default = false): mixed
{
    return $GLOBALS['derma_vault_test_options'][$option] ?? $default;
}
