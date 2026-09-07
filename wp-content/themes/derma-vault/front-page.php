<?php defined('ABSPATH') || exit; get_header(); $approved = dv_theme_approved(); ?>
<main id="main">
  <section class="home-intro shell">
    <svg class="intro-artwork" viewBox="0 0 640 640" aria-hidden="true" focusable="false">
      <circle class="intro-orbit intro-orbit-outer" cx="320" cy="320" r="286" />
      <circle class="intro-orbit intro-orbit-inner" cx="320" cy="320" r="228" />
      <path class="intro-monogram" d="M205 188v264h56c96 0 146-51 146-132s-50-132-146-132h-56Z" />
      <path class="intro-monogram" d="m355 218 65 224 66-224" />
    </svg>
    <div class="intro-copy">
      <h1><?php if ($approved) : ?>배움이 쌓이는 곳,<br><em>당신의 아카이브.</em><?php else : ?>더 깊이 배우고,<br><em>다시 꺼내보다.</em><?php endif; ?></h1>
      <p class="intro-description"><?php if ($approved) : ?><?php echo esc_html(wp_get_current_user()->display_name); ?>님, 반갑습니다.<br>필요한 강의와 자료를 차분히 살펴보세요.<?php else : ?>의료진을 위한 강의와 제품 자료,<br>필요한 순간에 만나는 Derma Vault.<?php endif; ?></p>
      <a class="button button-teal" href="<?php echo esc_url(home_url($approved ? '/videos/' : '/login/')); ?>"><?php echo $approved ? '영상 둘러보기' : '로그인하고 둘러보기'; ?><?php dv_theme_icon(); ?></a>
      <?php if (!$approved) : ?><p class="intro-note"><?php dv_theme_icon('lock'); ?>거래처 의료진을 위한 승인 회원 전용 공간입니다.</p><?php endif; ?>
    </div>
    <div class="archive-directory" aria-label="아카이브 구성">
      <div class="directory-heading"><span>배움의 서가</span><span class="directory-wordmark" lang="en">The learning collection</span></div>
      <?php $descriptions = ['dv_video' => '지난 웨비나를 다시 만나는 시간', 'dv_material' => '제품별로 정리된 참고 자료', 'dv_seminar' => '다가오는 만남과 배움의 일정', 'dv_notice' => '놓치지 말아야 할 새로운 소식']; $directory_icons = ['dv_video' => 'video', 'dv_material' => 'file', 'dv_seminar' => 'calendar', 'dv_notice' => 'bell']; foreach (dv_theme_types() as $type => $info) : ?>
      <a class="directory-row" href="<?php echo esc_url(home_url('/' . $info[0] . '/')); ?>"><?php dv_theme_icon($directory_icons[$type], 'directory-context-icon'); ?><div class="directory-row-copy"><span class="directory-title"><?php echo esc_html($info[1]); ?></span><span class="directory-description"><?php echo esc_html($descriptions[$type]); ?></span></div><?php dv_theme_icon(); ?></a>
      <?php endforeach; ?>
      <p class="directory-caption">다시 보고, 찾아 읽고, 함께 나누는 지식.</p>
    </div>
  </section>

  <?php if ($approved) : ?>
    <section class="archive-section shell"><div class="section-heading"><div><h2>새로 담긴 영상</h2><p>최근 공개된 강의를 만나보세요.</p></div><a class="text-link" href="<?php echo esc_url(home_url('/videos/')); ?>">전체 영상 <?php dv_theme_icon(); ?></a></div>
    <?php $videos = dv_theme_recent('dv_video'); if ($videos->have_posts()) : ?><div class="content-grid"><?php while ($videos->have_posts()) : $videos->the_post(); get_template_part('parts/content-card'); endwhile; ?></div><?php else : ?><div class="empty-state compact"><h3>첫 번째 강의를 준비하고 있습니다.</h3><p>공개된 영상은 이곳에 차례로 모입니다.</p></div><?php endif; wp_reset_postdata(); ?></section>
    <div class="home-secondary shell">
      <?php foreach (['dv_material', 'dv_seminar'] as $type) : $info = dv_theme_types()[$type]; $items = dv_theme_recent($type, 3); ?>
      <section><div class="section-heading"><h2><?php echo esc_html($info[1]); ?></h2><a class="text-link" href="<?php echo esc_url(home_url('/' . $info[0] . '/')); ?>">전체 보기 <?php dv_theme_icon(); ?></a></div>
      <?php if ($items->have_posts()) : ?><div class="content-list"><?php while ($items->have_posts()) : $items->the_post(); get_template_part('parts/content-card'); endwhile; ?></div><?php else : ?><p class="quiet-empty">공개된 <?php echo esc_html($info[2]); ?>가 아직 없습니다. 새로운 소식을 기다려 주세요.</p><?php endif; wp_reset_postdata(); ?></section>
      <?php endforeach; ?>
    </div>
  <?php else : ?>
    <section class="public-guide shell"><div class="guide-lead"><h2>흩어져 있던 배움을,<br>하나의 흐름으로.</h2><p>강의를 다시 살펴보고, 필요한 자료를 찾고,<br>다음 세미나까지 이어가세요.</p></div><div class="guide-copy"><p>Derma Vault는 거래처 의료진을 위한 교육 아카이브입니다. 회원가입 후 담당자의 승인이 완료되면 영상과 자료, 공지와 세미나 일정을 확인할 수 있습니다.</p><a class="text-link" href="<?php echo esc_url(home_url('/register/')); ?>">회원가입 신청하기 <?php dv_theme_icon(); ?></a><div class="membership-steps" aria-label="이용 절차"><span class="membership-step"><?php dv_theme_icon('user-add'); ?><span>회원가입</span></span><?php dv_theme_icon('arrow', 'step-arrow'); ?><span class="membership-step"><?php dv_theme_icon('shield-check'); ?><span>담당자 승인</span></span><?php dv_theme_icon('arrow', 'step-arrow'); ?><span class="membership-step"><?php dv_theme_icon('archive'); ?><span>아카이브 이용</span></span></div></div></section>
  <?php endif; ?>
</main>
<?php get_footer(); ?>
