<?php
declare(strict_types=1);

// Run with: docker compose exec -T e2e php < tests/E2E/runtime-security.php
if (getenv('WORDPRESS_TABLE_PREFIX') !== 'dv_e2e_20260905_') {
    throw new RuntimeException('Requires isolated E2E tables.');
}
require '/var/www/html/wp-load.php';

$failures = [];
$check = static function (bool $ok, string $label) use (&$failures): void {
    if (!$ok) { $failures[] = $label; }
};
wp_set_current_user(0);
foreach (\DermaVault\Content\ContentTypes::PROTECTED_TYPES as $type) {
    $post = get_page_by_path('e2e-' . $type, OBJECT, $type);
    if (!$post) { throw new RuntimeException('Base E2E content required.'); }
    $request = new WP_REST_Request('GET', '/oembed/1.0/embed');
    $request->set_param('url', get_permalink($post));
    $response = rest_do_request($request);
    $check($response->get_status() === 404, 'anonymous oEmbed suppressed: ' . $type);
    $check(!str_contains(wp_json_encode($response->get_data(), JSON_UNESCAPED_UNICODE), $post->post_title), 'oEmbed title hidden: ' . $type);
}
$provider = new WP_Sitemaps_Posts();
$types = $provider->get_object_subtypes();
foreach (\DermaVault\Content\ContentTypes::PROTECTED_TYPES as $type) {
    $check(!isset($types[$type]), 'sitemap enumeration suppressed: ' . $type);
}

$admin = get_user_by('login', 'dv-e2e-admin');
$pending = get_user_by('login', 'dv-e2e-pending');
if (!$admin || !$pending) { throw new RuntimeException('Base E2E users required.'); }
// Synthetic evidence reference: no source object or member metadata is changed.
add_filter('get_user_metadata', static function ($value, $id, $key) use ($pending) {
    return $id === $pending->ID && $key === 'derma_evidence_object_key'
        ? 'evidence/00000000-0000-4000-8000-000000000001' : $value;
}, 10, 3);
add_filter('wp_die_handler', static fn () => static function () { throw new RuntimeException('denied'); });
$destination = null;
add_filter('wp_redirect', static function ($url) use (&$destination) {
    $destination = $url;
    throw new RuntimeException('redirect captured');
});
putenv('S3_ENDPOINT=https://evidence.example.invalid:9443');
putenv('S3_FORCE_PATH_STYLE=true');
$page = new \DermaVault\Membership\AdminMemberPage(new \DermaVault\Membership\RegistrationService());
$invoke = static function ($controller, int $userId, string $nonce) use ($pending, &$destination): ?string {
    wp_set_current_user($userId);
    $_POST = ['member_id' => (string) $pending->ID, '_wpnonce' => $nonce, 'redirect_to' => 'https://attacker.invalid'];
    $destination = null;
    try { $controller->handleEvidenceView(); } catch (RuntimeException) {}
    return $destination;
};
wp_set_current_user($admin->ID);
$nonce = wp_create_nonce('derma-vault-evidence-view-' . $pending->ID);
$url = $invoke($page, $admin->ID, $nonce);
$check(is_string($url) && str_starts_with($url, 'https://evidence.example.invalid:9443/') && str_contains($url, 'X-Amz-Signature='), 'actual WordPress redirect preserves configured signed S3 origin');
$check($invoke($page, 0, $nonce) === null, 'anonymous evidence denied');
$check($invoke($page, $pending->ID, $nonce) === null, 'pending evidence denied');
$check($invoke($page, $admin->ID, 'bad-nonce') === null, 'invalid evidence nonce denied');

$features = new \DermaVault\Security\SecurityFeatures();
$approved = get_user_by('login', 'dv-e2e-approved');
if (!$approved) { throw new RuntimeException('Approved E2E user required.'); }
$check(
    $features->redirectNonStaffAfterLogin('https://example.test/wp-admin/', '', $approved) === home_url('/'),
    'approved members are redirected away from wp-admin after login',
);
$check(
    $features->redirectNonStaffAfterLogin('https://example.test/wp-admin/', '', $pending) === home_url('/pending/'),
    'pending members are redirected to pending after login',
);
$check(
    $features->redirectNonStaffAfterLogin('https://example.test/wp-admin/', '', $admin) === 'https://example.test/wp-admin/',
    'staff keep wp-admin login redirect',
);
$GLOBALS['pagenow'] = 'index.php';
wp_set_current_user($approved->ID);
$destination = null;
try {
    $features->blockNonStaffAdminAccess();
    $check(false, 'approved members must not remain in wp-admin');
} catch (RuntimeException) {
    $check($destination === home_url('/'), 'approved members are bounced from wp-admin to the front site');
}
$destination = null;
wp_set_current_user($admin->ID);
try {
    $features->blockNonStaffAdminAccess();
    $check(true, 'staff may use wp-admin');
} catch (RuntimeException) {
    $check(false, 'staff must not be bounced from wp-admin');
}

foreach (['https://attacker.invalid/file', 'http://evidence.example.invalid:9443/file', 'https://evidence.example.invalid/file', 'https://user@evidence.example.invalid:9443/file'] as $badUrl) {
    $storage = new class($badUrl) implements \DermaVault\Storage\ObjectStorage {
        public function __construct(private string $url) {}
        public function putPrivate(string $key, \Psr\Http\Message\StreamInterface $body, string $type): void {}
        public function delete(string $key): void {}
        public function temporaryUrl(string $key, int $ttl): \Psr\Http\Message\UriInterface { return new \GuzzleHttp\Psr7\Uri($this->url); }
    };
    wp_set_current_user($admin->ID);
    $nonce = wp_create_nonce('derma-vault-evidence-view-' . $pending->ID);
    $controller = new \DermaVault\Membership\AdminMemberPage(new \DermaVault\Membership\RegistrationService(), $storage);
    $check($invoke($controller, $admin->ID, $nonce) === null, 'untrusted generated evidence origin rejected');
}
if ($failures) { fwrite(STDERR, implode("\n", $failures) . "\n"); exit(1); }
echo "PASS: actual WordPress oEmbed/sitemaps, signed evidence redirect, origin validation and unauthorized evidence access.\n";
