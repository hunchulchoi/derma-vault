<?php defined('ABSPATH') || exit; get_header(); ?>
<main id="main" class="shell detail-page">
<?php while (have_posts()) : the_post(); $id = get_the_ID(); $type = get_post_type(); $info = dv_theme_types()[$type]; ?>
  <a class="back-link" href="<?php echo esc_url(home_url('/' . $info[0] . '/')); ?>"><?php dv_theme_icon('arrow', 'reverse'); ?><?php echo esc_html($info[1]); ?>로 돌아가기</a>
  <header class="detail-heading"><h1><?php the_title(); ?></h1><div class="detail-meta"><span><?php echo esc_html($info[2]); ?></span><time datetime="<?php echo esc_attr(get_the_date('c')); ?>"><?php echo esc_html(get_the_date('Y.m.d')); ?></time><?php foreach (['derma_presenter', 'derma_duration'] as $key) : $value = get_post_meta($id, $key, true); if ($value && $type === 'dv_video') : ?><span><?php echo esc_html($value); ?></span><?php endif; endforeach; ?></div></header>
  <?php if ($type === 'dv_video') : $vimeo = (string) get_post_meta($id, 'derma_vimeo_id', true); ?>
    <?php if (preg_match('/^\d+$/', $vimeo)) : ?><div class="video-player"><iframe src="<?php echo esc_url('https://player.vimeo.com/video/' . $vimeo . '?dnt=1'); ?>" title="Vimeo 영상 플레이어" allow="fullscreen; picture-in-picture" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe></div><?php else : ?><div class="video-unavailable"><?php dv_theme_icon('play'); ?><h2>영상을 준비하고 있습니다.</h2><p>영상이 연결되면 이 페이지에서 재생할 수 있습니다.</p></div><?php endif; ?>
  <?php elseif ($type === 'dv_material') : get_template_part('parts/material-viewer');
    elseif ($type === 'dv_seminar') : $start = get_post_meta($id, 'derma_seminar_starts_at', true); $end = get_post_meta($id, 'derma_seminar_ends_at', true); $location = get_post_meta($id, 'derma_seminar_location', true); $registration = (string) get_post_meta($id, 'derma_seminar_registration_url', true); ?>
    <div class="seminar-information"><dl><div><dt>일정</dt><dd><?php echo esc_html($start ?: '일정 안내 예정'); ?><?php if ($end) { echo ' ~ ' . esc_html($end); } ?></dd></div><div><dt>장소</dt><dd><?php echo esc_html($location ?: '장소 안내 예정'); ?></dd></div></dl>
    <?php if ($registration && wp_parse_url($registration, PHP_URL_SCHEME) === 'https' && (!$end || strtotime($end) >= time())) : ?><a class="button button-teal" href="<?php echo esc_url($registration); ?>" target="_blank" rel="noopener noreferrer">외부 사이트에서 신청 <?php dv_theme_icon(); ?><span class="screen-reader-text">(새 창)</span></a><p class="form-hint">신청은 외부 등록 페이지에서 진행됩니다.</p><?php else : ?><p class="muted">현재 신청 가능한 외부 링크가 없습니다.</p><?php endif; ?></div>
  <?php endif; ?>
  <div class="prose"><?php the_content(); ?></div>
  <div class="detail-end"><p>이 콘텐츠는 승인 회원을 위한 교육 자료입니다.</p><a class="text-link" href="<?php echo esc_url(home_url('/' . $info[0] . '/')); ?>">목록으로 <?php dv_theme_icon(); ?></a></div>
<?php endwhile; ?></main><?php get_footer(); ?>
