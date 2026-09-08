<?php defined('ABSPATH') || exit; ?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head><meta charset="<?php bloginfo('charset'); ?>"><meta name="viewport" content="width=device-width, initial-scale=1"><?php wp_head(); ?></head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link" href="#main">본문으로 바로가기</a>
<aside class="demo-banner" role="complementary" aria-label="시연용 데모 사이트 안내">
  <div class="demo-banner-inner shell">
    <span class="demo-badge">DEMO</span>
    <span class="demo-text">본 웹사이트는 기능 및 디자인 검증을 위한 <strong>시연용 가상 웹사이트</strong>입니다. 수록된 모든 정보는 완전한 가상의 데이터이므로 이용에 착오 없으시기 바랍니다.</span>
    <?php if (!is_user_logged_in() && get_query_var('dv_page') !== 'login') : ?>
    <form method="post" action="<?php echo esc_url(home_url('/login/')); ?>" class="demo-banner-form">
      <?php wp_nonce_field('dv_demo_login'); ?>
      <input type="hidden" name="dv_demo_login" value="1">
      <input type="hidden" name="redirect_to" value="<?php echo esc_attr(home_url(isset($_SERVER['REQUEST_URI']) ? wp_unslash($_SERVER['REQUEST_URI']) : '/')); ?>">
      <button type="submit" class="demo-banner-btn"><?php dv_theme_icon('shield-check'); ?> <span>데모 ID로 로그인</span></button>
    </form>
    <?php endif; ?>
  </div>
</aside>
<?php get_template_part('parts/header'); ?>
<?php dv_theme_breadcrumbs(); ?>
