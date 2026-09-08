<?php defined('ABSPATH') || exit; get_header(); ?>
<main id="main" class="shell detail-page">
<?php while (have_posts()) : the_post(); $id = get_the_ID(); $type = get_post_type(); $info = dv_theme_types()[$type]; dv_theme_mark_content_seen($id); ?>
  <a class="back-link" href="<?php echo esc_url(home_url('/' . $info[0] . '/')); ?>"><?php echo esc_html($info[1]); ?>로 돌아가기</a>
  <header class="detail-heading"><h1><?php the_title(); ?></h1><div class="detail-meta"><span><?php echo esc_html($info[2]); ?></span><time datetime="<?php echo esc_attr(get_the_date('c')); ?>"><?php echo esc_html(get_the_date('Y.m.d')); ?></time><?php foreach (['derma_presenter', 'derma_duration'] as $key) : $value = get_post_meta($id, $key, true); if ($value && $type === 'dv_video') : ?><span><?php echo esc_html($value); ?></span><?php endif; endforeach; ?></div></header>
  <?php if ($type === 'dv_video') : $vimeo = (string) get_post_meta($id, 'derma_vimeo_id', true); ?>
    <?php if (preg_match('/^\d+$/', $vimeo)) : ?><div class="video-player"><iframe src="<?php echo esc_url('https://player.vimeo.com/video/' . $vimeo . '?dnt=1'); ?>" title="Vimeo 영상 플레이어" allow="fullscreen; picture-in-picture" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe></div><?php else : ?><div class="video-unavailable"><?php dv_theme_icon('play'); ?><h2>영상을 준비하고 있습니다.</h2><p>영상이 연결되면 이 페이지에서 재생할 수 있습니다.</p></div><?php endif; ?>
  <?php elseif ($type === 'dv_material') : get_template_part('parts/material-viewer');
    elseif ($type === 'dv_seminar') :
      get_template_part('parts/seminar-detail-content', null, ['post_id' => $id, 'is_drawer' => false]);
  ?>
  <?php endif; ?>
  <?php if ($type !== 'dv_seminar') : ?>
    <div class="prose"><?php the_content(); ?></div>
  <?php endif; ?>
  <div class="detail-end"><p><?php echo $type === 'dv_material' ? '심의본 원본 규격으로만 사용하고, 캡처·무단 배포를 하지 마세요.' : ($type === 'dv_video' ? '온디맨드 VOD는 승인 회원 전용이며 외부 퍼가기를 허용하지 않습니다.' : '이 콘텐츠는 승인 회원을 위한 교육·안내 자료입니다.'); ?></p><a class="button button-outline" href="<?php echo esc_url(home_url('/' . $info[0] . '/')); ?>">목록으로</a></div>
<?php endwhile; ?></main><?php get_footer(); ?>
