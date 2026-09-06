<?php
declare(strict_types=1);
if (getenv('WORDPRESS_TABLE_PREFIX') !== 'dv_e2e_20260905_') {
    throw new RuntimeException('Refusing to seed a non-test database prefix.');
}
require '/var/www/html/wp-load.php';
add_filter('pre_wp_mail', '__return_true');
$credentials = [];
foreach (['approved', 'pending', 'admin'] as $kind) {
    $login = 'dv-e2e-' . $kind;
    $user = get_user_by('login', $login);
    $password = bin2hex(random_bytes(24));
    $data = [
        'user_login' => $login, 'user_pass' => $password,
        'user_email' => $kind . '@example.invalid',
        'display_name' => '검증용 ' . $kind,
        'role' => $kind === 'admin' ? 'administrator' : 'subscriber',
    ];
    if ($user) { $data['ID'] = $user->ID; }
    $id = $user ? wp_update_user($data) : wp_insert_user($data);
    if (is_wp_error($id)) { throw new RuntimeException('Cannot create E2E account.'); }
    update_user_meta($id, 'derma_membership_status', $kind === 'pending' ? 'pending' : 'approved');
    update_user_meta($id, 'derma_hospital', '검증 전용 의원');
    $credentials[$kind] = ['username' => $login, 'password' => $password];
}
foreach (['dv_video' => '리프팅 교육 영상', 'dv_material' => '제품 안내 자료', 'dv_seminar' => '라이브 세미나', 'dv_notice' => '자료실 이용 안내'] as $type => $title) {
    $slug = 'e2e-' . $type;
    $existing = get_page_by_path($slug, OBJECT, $type);
    if (!$existing) {
        $id = wp_insert_post([
            'post_type' => $type, 'post_status' => 'publish',
            'post_name' => $slug, 'post_title' => '[예시] ' . $title,
            'post_content' => '인터페이스 검증을 위한 예시 콘텐츠입니다. 실제 임상 자료가 아닙니다.',
        ], true);
        if (is_wp_error($id)) { throw new RuntimeException('Cannot seed E2E content.'); }
    }
}
file_put_contents('/tmp/dv-e2e-credentials.json', json_encode($credentials, JSON_THROW_ON_ERROR));
chmod('/tmp/dv-e2e-credentials.json', 0600);
flush_rewrite_rules(true);
echo "Synthetic E2E users/content ready; credentials stored only inside test container.\n";
