<?php
/**
 * Seminar Left Offcanvas Drawer Component & Pre-rendered Templates
 */
defined('ABSPATH') || exit;

$seminarPosts = get_posts([
    'post_type' => 'dv_seminar',
    'post_status' => 'publish',
    'posts_per_page' => -1,
    'orderby' => 'meta_value',
    'meta_key' => 'derma_seminar_starts_at',
    'order' => 'ASC',
]);
?>
<!-- Seminar Left Offcanvas Backdrop -->
<div class="seminar-offcanvas-backdrop" id="seminar-offcanvas-backdrop" aria-hidden="true"></div>

<!-- Seminar Left Offcanvas Drawer -->
<aside id="seminar-offcanvas" class="seminar-offcanvas is-left" role="dialog" aria-modal="true" aria-labelledby="seminar-offcanvas-kicker-title" aria-hidden="true" tabindex="-1">
  <div class="seminar-offcanvas-header">
    <div class="offcanvas-header-title-wrap">
      <span class="offcanvas-kicker" id="seminar-offcanvas-kicker-title">
        <?php dv_theme_icon('calendar'); ?>
        <span>세미나 상세 안내</span>
      </span>
    </div>
    <div class="offcanvas-header-actions">
      <a href="#" id="seminar-offcanvas-external-link" class="offcanvas-icon-btn" title="새 탭에서 전체 페이지로 열기" target="_blank" rel="noopener noreferrer">
        <?php dv_theme_icon('external'); ?>
        <span class="screen-reader-text">새 탭에서 전체 페이지로 열기</span>
      </a>
      <button type="button" class="offcanvas-close-btn" id="seminar-offcanvas-close" aria-label="세미나 상세 닫기 (Esc)">
        <?php dv_theme_icon('close'); ?>
      </button>
    </div>
  </div>

  <div class="seminar-offcanvas-body" id="seminar-offcanvas-body">
    <div class="seminar-offcanvas-placeholder">
      <p class="muted">세미나를 선택하면 상세 일정이 여기에 표시됩니다.</p>
    </div>
  </div>
</aside>

<!-- Pre-rendered Seminar Templates for 0ms Instant Drawer Display -->
<div class="seminar-templates" hidden aria-hidden="true">
  <?php foreach ($seminarPosts as $sPost) : ?>
    <template id="seminar-template-<?php echo esc_attr((string) $sPost->ID); ?>" data-seminar-url="<?php echo esc_url(get_permalink($sPost)); ?>">
      <?php get_template_part('parts/seminar-detail-content', null, ['post_id' => $sPost->ID, 'is_drawer' => true]); ?>
    </template>
  <?php endforeach; ?>
</div>

<div class="seminar-toast" id="seminar-toast" role="status" aria-live="polite" hidden></div>
