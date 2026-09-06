<?php
declare(strict_types=1);
// One-time, explicitly authorized demo installation. Never reset existing users.
if (getenv('WORDPRESS_TABLE_PREFIX') !== 'dv_'
    || getenv('WP_URL') !== 'https://derma-demo.devfor.link') {
    throw new RuntimeException('Demo installation scope mismatch.');
}
define('WP_INSTALLING', true);
require '/var/www/html/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/upgrade.php';
if (is_blog_installed()) {
    throw new RuntimeException('Already installed; refusing to change credentials.');
}
add_filter('pre_wp_mail', '__return_true');
$password = bin2hex(random_bytes(24));
$credentials = [
    'url' => 'https://derma-demo.devfor.link/wp-admin/',
    'username' => 'derma-admin',
    'email' => 'derma-admin@example.invalid',
    'password' => $password,
];
// Save before installation so even an interrupted run retains the generated secret.
$path = '/tmp/derma-demo-admin.json';
$handle = fopen($path, 'x');
if ($handle === false) { throw new RuntimeException('Credential file already exists.'); }
chmod($path, 0600);
fwrite($handle, json_encode($credentials, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
fclose($handle);
$result = wp_install('Derma Vault', $credentials['username'], $credentials['email'], false, '', $password);
if (is_wp_error($result)) { throw new RuntimeException('Installation failed.'); }
update_option('timezone_string', 'Asia/Seoul');
update_option('blog_public', 0);
update_option('users_can_register', 0);
update_option('permalink_structure', '/%postname%/');
echo "Demo installed; credentials saved privately, not printed.\n";
