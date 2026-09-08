<?php defined('ABSPATH') || exit; ?>
<header class="site-header"><div class="header-inner shell">
  <a class="brand" href="<?php echo esc_url(home_url('/')); ?>" aria-label="Derma Vault 홈"><?php dv_theme_brand(); ?></a>
  <?php
  dv_theme_search_field([
      'id' => 'header-search',
      'name' => 's',
      'action' => home_url('/'),
      'type' => '',
      'placeholder' => '아카이브 검색',
      'value' => is_search() ? get_search_query() : '',
      'compact' => true,
  ]);
  ?>
  <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="site-nav" aria-label="메뉴 열기"><?php dv_theme_icon('menu'); ?></button>
  <nav id="site-nav" class="site-nav" aria-label="주 메뉴">
    <?php $navIcons = dv_theme_type_icons(); ?>
    <?php foreach (dv_theme_types() as $type => $info) : ?><a href="<?php echo esc_url(home_url('/' . $info[0] . '/')); ?>" <?php if (is_post_type_archive($type) || is_singular($type)) { echo 'aria-current="page"'; } ?>><?php dv_theme_icon($navIcons[$type] ?? 'arrow', 'nav-icon'); ?><?php echo esc_html($info[1]); ?></a><?php endforeach; ?>
    <div class="nav-account">
    <?php if (is_user_logged_in()) : ?><a class="account-link" href="<?php echo esc_url(home_url('/profile/')); ?>"><?php dv_theme_icon('user', 'nav-icon'); ?>내 정보</a><a class="button button-small button-dark logout-link" href="<?php echo esc_url(wp_logout_url(home_url('/'))); ?>" aria-label="로그아웃"><?php dv_theme_icon('logout', 'nav-icon'); ?></a>
    <?php else : ?><a class="account-link" href="<?php echo esc_url(home_url('/login/')); ?>"><?php dv_theme_icon('login', 'nav-icon'); ?>로그인</a><a class="button button-small button-dark" href="<?php echo esc_url(home_url('/register/')); ?>"><?php dv_theme_icon('user-add', 'nav-icon'); ?>회원가입</a><?php endif; ?>
    </div>
  </nav>
</div></header>
