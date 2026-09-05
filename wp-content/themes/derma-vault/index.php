<?php defined('ABSPATH') || exit; get_header(); ?>
<main id="main" class="shell reading-page"><h1><?php echo is_search() ? '통합 검색' : 'Derma Vault'; ?></h1>
<?php if (have_posts()) : while (have_posts()) : the_post(); get_template_part('parts/content-card'); endwhile; the_posts_pagination(); else : ?><div class="empty-state"><h2>아직 등록된 내용이 없습니다.</h2><p>새로운 내용이 준비되면 이곳에서 확인할 수 있습니다.</p><a class="text-link" href="<?php echo esc_url(home_url('/')); ?>">홈으로 돌아가기 <?php dv_theme_icon(); ?></a></div><?php endif; ?></main><?php get_footer(); ?>
