<?php
defined('ABSPATH') || exit;
$type = get_post_type();
$info = dv_theme_types()[$type] ?? ['', '아카이브', '콘텐츠'];
$video = $type === 'dv_video';
$material = $type === 'dv_material';
$notice = $type === 'dv_notice';
$id = get_the_ID();
$taxonomy = $video ? 'dv_video_category' : 'dv_material_product';
$terms = get_the_terms($id, $taxonomy);
$tag = !is_wp_error($terms) && $terms ? $terms[0]->name : $info[2];
$duration = (string) get_post_meta($id, 'derma_duration', true);
$date = $type === 'dv_seminar' ? (string) get_post_meta($id, 'derma_seminar_starts_at', true) : '';
$seminarEnd = $type === 'dv_seminar' ? (string) get_post_meta($id, 'derma_seminar_ends_at', true) : '';
$seminarLocation = $type === 'dv_seminar' ? (string) get_post_meta($id, 'derma_seminar_location', true) : '';
$file_info = $material ? dv_theme_material_info($id) : null;
$posted = get_the_date('Y.m.d');
$postedRel = dv_theme_relative_time();
$isNew = dv_theme_is_unseen_new($id);
$presenter = $video ? (string) get_post_meta($id, 'derma_presenter', true) : '';
if ($type === 'dv_seminar') {
    $detail = dv_theme_seminar_time_range($date, $seminarEnd);
} elseif ($presenter !== '') {
    $detail = $presenter;
} else {
    $detail = $posted;
}
$isMySeminar = ($type === 'dv_seminar' && is_user_logged_in() && dv_theme_is_seminar_registered($id));
$showMetaDetail = ! $material && ! $notice;
?>
<article class="content-card <?php echo $video ? 'video-card' : ($material ? 'material-card list-card' : 'list-card'); ?><?php echo $isMySeminar ? ' is-registered-seminar-card' : ''; ?><?php echo $isNew ? ' is-new' : ''; ?>"<?php echo $type === 'dv_seminar' ? ' data-seminar-id="' . esc_attr((string) $id) . '"' : ''; ?>>
  <?php if ($video) : ?>
  <a class="video-cover" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
    <?php
    $vimeoId = (string) get_post_meta($id, 'derma_vimeo_id', true);
    $vimeoThumb = $vimeoId !== '' ? dv_theme_vimeo_thumbnail($vimeoId) : '';
    if (has_post_thumbnail()) :
        the_post_thumbnail('medium_large', ['loading' => 'lazy', 'alt' => '']);
    elseif ($vimeoThumb !== '') :
        ?><img class="video-thumb" src="<?php echo esc_url($vimeoThumb); ?>" alt="" loading="lazy" decoding="async" referrerpolicy="no-referrer"><?php
    else :
        ?><span class="cover-type" lang="en">DERMA VAULT<br><strong>Learning<br>archive.</strong></span><?php
    endif;
    ?>
    <span class="play-control"><?php dv_theme_icon('play'); ?></span><?php if ($duration !== '') : ?><span class="duration"><?php echo esc_html($duration); ?></span><?php endif; ?>
  </a>
  <?php elseif ($type === 'dv_seminar' && $date !== '' && strtotime($date) !== false) : ?><a href="<?php the_permalink(); ?>" class="calendar-date<?php echo $isMySeminar ? ' is-my-registered' : ''; ?>" data-seminar-open="<?php echo esc_attr((string) $id); ?>" data-seminar-url="<?php echo esc_url(get_permalink($id)); ?>"><span><?php echo esc_html(wp_date('M', strtotime($date))); ?></span><strong><?php echo esc_html(wp_date('d', strtotime($date))); ?></strong><?php if ($isMySeminar) : ?><span class="cal-date-my-tag">신청</span><?php endif; ?></a>
  <?php elseif ($material && $file_info) : ?>
    <div class="material-card-icon is-<?php echo esc_attr($file_info['is_image'] ? 'image' : 'pdf'); ?>" aria-hidden="true">
      <?php dv_theme_icon($file_info['icon']); ?>
      <span class="file-format-tag"><?php echo esc_html($file_info['ext']); ?></span>
    </div>
  <?php elseif ($type === 'dv_material') : ?><div class="file-mark"><?php dv_theme_icon('file'); ?></div><?php endif; ?>
  <div class="card-copy">
    <div class="card-meta">
      <span><?php echo esc_html($tag); ?></span>
      <?php if ($isNew) : ?><span class="badge badge-new">NEW</span><?php endif; ?>
      <?php if ($isMySeminar) : ?><span class="badge badge-my-registered js-card-my-registered-badge"><?php dv_theme_icon('check'); ?> 내가 신청한 세미나</span><?php endif; ?>
      <?php if ($notice && get_post_meta($id, 'derma_is_important', true) === '1') : ?><span class="badge">중요</span><?php endif; ?>
      <?php if ($type === 'dv_seminar' && $seminarLocation !== '') : ?><span class="card-location"><?php echo esc_html($seminarLocation); ?></span><?php endif; ?>
      <?php if ($showMetaDetail && $detail !== '') : ?><span class="card-detail"><?php echo esc_html($detail); ?></span><?php endif; ?>
    </div>
    <h2 class="card-title-row">
      <a href="<?php the_permalink(); ?>"<?php echo $type === 'dv_seminar' ? ' data-seminar-open="' . esc_attr((string) $id) . '" data-seminar-url="' . esc_url(get_permalink($id)) . '"' : ''; ?>><?php echo dv_theme_highlight_search(get_the_title()); ?></a>
      <?php if ($notice) : ?><time class="card-title-date" datetime="<?php echo esc_attr(get_the_date('c')); ?>" title="<?php echo esc_attr($posted); ?>"><?php echo esc_html($postedRel); ?></time><?php endif; ?>
    </h2>
    <?php if ($material && (!empty($file_info['filename']) || (!empty($file_info['download_allowed'])))) : ?>
      <div class="card-bottom-row">
        <?php if (!empty($file_info['filename'])) : ?>
          <p class="card-filename" title="<?php echo esc_attr($file_info['filename']); ?>">
            <span class="card-filename-name"><?php echo esc_html($file_info['filename']); ?></span>
            <?php if (!empty($file_info['filesize'])) : ?>
              <span class="file-size-badge"><?php echo esc_html($file_info['filesize']); ?></span>
            <?php endif; ?>
            <time class="card-filename-date" datetime="<?php echo esc_attr(get_the_date('c')); ?>" title="<?php echo esc_attr($posted); ?>"><?php echo esc_html($postedRel); ?></time>
          </p>
        <?php endif; ?>
        <?php if (!empty($file_info['download_allowed'])) : ?>
          <a class="card-download-btn" href="<?php the_permalink(); ?>?open=1&download=1" title="<?php echo esc_attr(($file_info['filename'] ?? '') . ' 다운로드'); ?>">
            <?php dv_theme_icon('download'); ?>
            <span>자료 다운로드</span>
          </a>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </div>
</article>
