<?php defined('ABSPATH') || exit; ?>
<header class="site-header"><div class="header-inner shell">
  <a class="brand" href="<?php echo esc_url(home_url('/')); ?>" aria-label="Derma Vault 홈">derma<span>vault</span><span class="brand-dot" aria-hidden="true"></span></a>
  <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="site-nav" aria-label="메뉴 열기"><?php dv_theme_icon('menu'); ?></button>
  <nav id="site-nav" class="site-nav" aria-label="주 메뉴">
    <?php foreach (dv_theme_types() as $type => $info) : ?><a href="<?php echo esc_url(home_url('/' . $info[0] . '/')); ?>" <?php if (is_post_type_archive($type) || is_singular($type)) { echo 'aria-current="page"'; } ?>><?php echo esc_html($info[1]); ?></a><?php endforeach; ?>
    <div class="nav-account">
    <?php if (is_user_logged_in()) : ?><a class="account-link" href="<?php echo esc_url(home_url('/profile/')); ?>">내 정보</a><a class="button button-small button-dark" href="<?php echo esc_url(wp_logout_url(home_url('/'))); ?>">로그아웃</a>
    <?php else : ?><a class="account-link" href="<?php echo esc_url(home_url('/login/')); ?>">로그인</a><a class="button button-small button-dark" href="<?php echo esc_url(home_url('/register/')); ?>">회원가입 <?php dv_theme_icon(); ?></a><?php endif; ?>
    </div>
  </nav>
</div></header>
