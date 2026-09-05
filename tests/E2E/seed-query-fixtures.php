<?php
declare(strict_types=1);
if (getenv('WORDPRESS_TABLE_PREFIX') !== 'dv_e2e_20260905_') {
    throw new RuntimeException('Refusing query fixtures outside the isolated E2E tables.');
}
require '/var/www/html/wp-load.php';
add_filter('pre_wp_mail', '__return_true');
$video = get_page_by_path('e2e-dv_video', OBJECT, 'dv_video');
if (!$video) { throw new RuntimeException('Base E2E seed required.'); }
update_post_meta($video->ID, 'derma_presenter', '예시 검색검증연자');
$term = term_exists('e2e-category', 'dv_video_category');
if (!$term) { $term = wp_insert_term('예시 검증 주제', 'dv_video_category', ['slug' => 'e2e-category']); }
if (is_wp_error($term)) { throw new RuntimeException('Cannot create E2E taxonomy.'); }
wp_set_object_terms($video->ID, [(int) $term['term_id']], 'dv_video_category');
if (function_exists('relevanssi_index_doc')) { relevanssi_index_doc($video->ID, true); }
for ($i = 1; $i <= 10; $i++) {
    $slug = 'e2e-pagination-' . $i;
    $post = get_page_by_path($slug, OBJECT, 'dv_notice');
    $id = $post ? $post->ID : wp_insert_post(['post_type' => 'dv_notice', 'post_status' => 'publish', 'post_name' => $slug, 'post_title' => '[예시] 페이지 탐색 검증 ' . $i, 'post_content' => '서버 페이지네이션 확인용 예시입니다. 실제 공지가 아닙니다.']);
    update_post_meta($id, 'derma_is_important', $i === 1 ? '1' : '0');
}
echo "Isolated search, taxonomy and pagination fixtures ready.\n";
