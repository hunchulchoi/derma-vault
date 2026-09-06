<?php
// Local-only WordPress E2E fixture. Refuses the production table namespace.
declare(strict_types=1);
if (getenv('WORDPRESS_TABLE_PREFIX') !== 'dv_e2e_20260905_'
    || getenv('WP_URL') !== 'http://127.0.0.1:18081') {
    throw new RuntimeException('E2E scope mismatch.');
}
define('WP_INSTALLING', true);
require '/var/www/html/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/upgrade.php';
if (!is_blog_installed()) {
    $password = bin2hex(random_bytes(24));
    $installed = wp_install('Derma Vault 검증', 'dv-e2e-admin', 'e2e-admin@example.invalid', false, '', $password);
    if (is_wp_error($installed)) {
        throw new RuntimeException('E2E installation failed.');
    }
    file_put_contents('/tmp/dv-e2e-credentials.json', json_encode([
        'username' => 'dv-e2e-admin', 'password' => $password,
    ], JSON_THROW_ON_ERROR));
    chmod('/tmp/dv-e2e-credentials.json', 0600);
}
update_option('timezone_string', 'Asia/Seoul');
update_option('blog_public', 0);
update_option('permalink_structure', '/%postname%/');
require_once ABSPATH . 'wp-admin/includes/plugin.php';
$result = activate_plugin('derma-vault/derma-vault.php');
if (is_wp_error($result)) {
    throw new RuntimeException('E2E plugin activation failed.');
}
if (is_file(WP_CONTENT_DIR . '/themes/derma-vault/style.css')) {
    switch_theme('derma-vault');
}
flush_rewrite_rules(true);
echo "E2E WordPress initialized; synthetic credentials are local to the test container.\n";
