<?php
/**
 * Update rich post_content with figures, images, timetables, and callouts across all seminars, materials, and notices.
 */
declare(strict_types=1);

require_once file_exists(__DIR__ . '/../wp-load.php') ? __DIR__ . '/../wp-load.php' : '/var/www/html/wp-load.php';

$contentsFile = __DIR__ . '/rich-post-contents.php';
if (!file_exists($contentsFile)) {
    $contentsFile = '/var/www/html/scripts/rich-post-contents.php';
}
if (!file_exists($contentsFile)) {
    // If running via stdin where __DIR__ is /var/www/html and scripts not mounted:
    $contentsFile = '/var/www/html/wp-content/themes/derma-vault/rich-post-contents.php';
}

$postsContent = file_exists($contentsFile) ? require $contentsFile : [];
if (empty($postsContent)) {
    echo "Warning: rich post contents file could not be loaded from {$contentsFile}\n";
    exit(1);
}

$updatedCount = 0;
foreach ($postsContent as $slug => $content) {
    $post = get_page_by_path($slug, OBJECT, ['dv_seminar', 'dv_material', 'dv_notice']);
    if ($post) {
        wp_update_post([
            'ID' => $post->ID,
            'post_content' => $content,
        ]);
        $updatedCount++;
        echo "Updated post [{$post->ID}] {$slug} ({$post->post_type})\n";
    } else {
        echo "Post not found for slug: {$slug}\n";
    }
}

wp_cache_flush();
echo "Total updated: {$updatedCount} posts.\n";
