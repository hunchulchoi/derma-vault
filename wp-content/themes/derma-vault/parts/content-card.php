<?php
defined('ABSPATH') || exit;
$type = get_post_type();
$info = dv_theme_types()[$type] ?? ['', '아카이브', '콘텐츠'];
$video = $type === 'dv_video';
$id = get_the_ID();
$taxonomy = $video ? 'dv_video_category' : 'dv_material_product';
$terms = get_the_terms($id, $taxonomy);
$tag = !is_wp_error($terms) && $terms ? $terms[0]->name : $info[2];
$duration = (string) get_post_meta($id, 'derma_duration', true);
$date = $type === 'dv_seminar' ? (string) get_post_meta($id, 'derma_seminar_starts_at', true) : '';
?>
<article class="content-card <?php echo $video ? 'video-card' : 'list-card'; ?>">
  <?php if ($video) : ?>
  <a class="video-cover" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
    <?php if (has_post_thumbnail()) : the_post_thumbnail('medium_large', ['loading' => 'lazy', 'alt' => '']); else : ?><span class="cover-type" lang="en">DERMA VAULT<br><strong>Learning<br>archive.</strong></span><?php endif; ?>
    <span class="play-control"><?php dv_theme_icon('play'); ?></span><?php if ($duration !== '') : ?><span class="duration"><?php echo esc_html($duration); ?></span><?php endif; ?>
  </a>
  <?php elseif ($type === 'dv_seminar' && $date !== '' && strtotime($date) !== false) : ?><div class="calendar-date"><span><?php echo esc_html(wp_date('M', strtotime($date))); ?></span><strong><?php echo esc_html(wp_date('d', strtotime($date))); ?></strong></div>
  <?php elseif ($type === 'dv_material') : ?><div class="file-mark"><?php dv_theme_icon('file'); ?></div><?php endif; ?>
  <div class="card-copy"><div class="card-meta"><span><?php echo esc_html($tag); ?></span><?php if ($type === 'dv_notice' && get_post_meta($id, 'derma_is_important', true) === '1') : ?><span class="badge">중요</span><?php endif; ?></div>
  <h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
  <p class="card-detail"><?php if ($video && get_post_meta($id, 'derma_presenter', true)) : echo esc_html(get_post_meta($id, 'derma_presenter', true)); else : echo esc_html($type === 'dv_seminar' && $date !== '' ? $date : get_the_date('Y.m.d')); endif; ?></p></div>
  <?php if (!$video) : ?><a class="row-arrow" href="<?php the_permalink(); ?>" aria-label="<?php echo esc_attr(get_the_title() . ' 자세히 보기'); ?>"><?php dv_theme_icon(); ?></a><?php endif; ?>
</article>
