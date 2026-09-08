<?php
/**
 * Template part for rendering seminar detail content.
 * Used by single.php and the seminar offcanvas drawer.
 *
 * @var array $args Arguments passed from get_template_part()
 */
defined('ABSPATH') || exit;

$id = isset($args['post_id']) ? (int) $args['post_id'] : get_the_ID();
$post = get_post($id);
if (!$post || $post->post_type !== 'dv_seminar') {
    return;
}

$start = (string) get_post_meta($id, 'derma_seminar_starts_at', true);
$end = (string) get_post_meta($id, 'derma_seminar_ends_at', true);
$location = (string) get_post_meta($id, 'derma_seminar_location', true);
$registration = (string) get_post_meta($id, 'derma_seminar_registration_url', true);
$isMySeminar = is_user_logged_in() && dv_theme_is_seminar_registered($id);
$isPast = ($end !== '' && strtotime($end) < time()) || ($end === '' && $start !== '' && strtotime($start) < time());
$permalink = get_permalink($id);
$title = get_the_title($id);
$isDrawer = !empty($args['is_drawer']);
?>
<article class="seminar-detail-inner" data-seminar-id="<?php echo esc_attr((string) $id); ?>" data-is-registered="<?php echo $isMySeminar ? 'true' : 'false'; ?>">
  <?php if ($isDrawer) : ?>
    <div class="offcanvas-content-header">
      <div class="offcanvas-badge-row">
        <span class="badge <?php echo $isPast ? 'badge-past' : 'badge-upcoming'; ?>"><?php echo $isPast ? '종료된 세미나' : '진행 예정'; ?></span>
        <span class="badge badge-my-registered js-registered-badge" <?php echo !$isMySeminar ? 'hidden' : ''; ?>><?php dv_theme_icon('check'); ?> 내가 신청한 세미나</span>
      </div>
      <h2 class="offcanvas-seminar-title"><?php echo esc_html($title); ?></h2>
      <div class="offcanvas-seminar-date-meta">
        <time datetime="<?php echo esc_attr(get_the_date('c', $post)); ?>"><?php echo esc_html(get_the_date('Y.m.d', $post)); ?> 등록</time>
      </div>
    </div>
  <?php endif; ?>

  <div class="seminar-registered-banner js-registered-banner" <?php echo !$isMySeminar ? 'hidden' : ''; ?>>
    <div class="banner-icon-wrap"><?php dv_theme_icon('check'); ?></div>
    <div class="banner-copy">
      <strong>내가 신청한 세미나입니다</strong>
      <p>참석 신청이 완료된 세미나입니다. 등록하신 계정으로 행사 전 접속 안내가 제공됩니다.</p>
    </div>
    <span class="banner-badge">신청 완료</span>
  </div>

  <div class="seminar-information">
    <dl>
      <div>
        <dt>일정</dt>
        <dd><?php echo esc_html($start ?: '일정 안내 예정'); ?><?php if ($end) { echo ' ~ ' . esc_html($end); } ?></dd>
      </div>
      <div>
        <dt>장소</dt>
        <dd><?php echo esc_html($location ?: '장소 안내 예정'); ?></dd>
      </div>
    </dl>
    <div class="seminar-action-group">
      <?php if (is_user_logged_in() && dv_theme_approved()) : ?>
        <form method="post" action="<?php echo esc_url(home_url('/seminars/')); ?>" class="seminar-reg-form js-seminar-reg-form" data-seminar-id="<?php echo esc_attr((string) $id); ?>">
          <?php wp_nonce_field('dv_toggle_seminar_' . $id); ?>
          <input type="hidden" name="dv_action" value="toggle_seminar_registration">
          <input type="hidden" name="seminar_id" value="<?php echo esc_attr((string) $id); ?>">
          <button type="submit" class="button js-reg-toggle-btn <?php echo $isMySeminar ? 'button-outline button-small btn-cancel-reg' : 'button-teal button-small'; ?>" data-registered="<?php echo $isMySeminar ? 'true' : 'false'; ?>">
            <?php if ($isMySeminar) : ?>
              <span>신청 취소</span>
            <?php else : ?>
              <?php dv_theme_icon('check'); ?><span>내 세미나로 등록(신청)</span>
            <?php endif; ?>
          </button>
        </form>
      <?php endif; ?>

      <?php if ($registration && wp_parse_url($registration, PHP_URL_SCHEME) === 'https' && !$isPast) : ?>
        <a class="button <?php echo $isMySeminar ? 'button-outline button-small' : 'button-teal'; ?>" href="<?php echo esc_url($registration); ?>" target="_blank" rel="noopener noreferrer">
          <span>사전등록(RSVP) 페이지</span>
          <?php dv_theme_icon('external', 'btn-icon-external'); ?>
          <span class="screen-reader-text">(새 창)</span>
        </a>
      <?php elseif ($isPast) : ?>
        <p class="muted">종료된 세미나입니다. 지난 세미나는 영상 아카이브 VOD로 확인하세요.</p>
      <?php endif; ?>

      <?php if ($isDrawer) : ?>
        <a class="button button-outline button-small offcanvas-permalink-btn" href="<?php echo esc_url($permalink); ?>" target="_blank" rel="noopener noreferrer" title="새 탭에서 전체 화면으로 보기">
          <span>전체 페이지로 보기</span>
          <?php dv_theme_icon('external'); ?>
        </a>
      <?php endif; ?>
    </div>
    <p class="form-hint">사전등록은 외부 페이지 또는 시스템 연동을 통해 신청 완료 상태로 동기화됩니다.</p>
  </div>

  <div class="prose">
    <?php
    $content = apply_filters('the_content', $post->post_content);
    echo $content;
    ?>
  </div>
</article>
