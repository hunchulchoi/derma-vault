<?php defined('ABSPATH') || exit; get_header(); $approved = dv_theme_approved(); ?>
<main id="main">
  <?php if ($approved) : ?>
    <section class="member-home shell">
      <header class="member-home-heading">
        <div class="member-home-greeting">
          <div class="page-heading-title">
            <span class="page-heading-icon" aria-hidden="true"><?php dv_theme_icon('archive'); ?></span>
            <h1><?php echo esc_html(wp_get_current_user()->display_name); ?>님, 반갑습니다.</h1>
          </div>
          <p>최근 공개된 교육 콘텐츠를 확인하세요.</p>
        </div>
        <a class="text-link" href="<?php echo esc_url(home_url('/videos/')); ?>">전체 아카이브</a>
      </header>

      <section class="member-registrations" aria-labelledby="member-registrations-heading">
        <div class="section-heading"><div><h2 id="member-registrations-heading">내가 신청한 세미나</h2><p>참석 예정인 일정을 한눈에 확인하세요.</p></div><a class="text-link" href="<?php echo esc_url(home_url('/seminars/')); ?>">일정 전체 보기</a></div>
        <?php $registrations = dv_theme_registered_seminars(get_current_user_id()); if ($registrations->have_posts()) : ?><div class="registered-seminar-grid"><?php while ($registrations->have_posts()) : $registrations->the_post(); $start = (string) get_post_meta(get_the_ID(), 'derma_seminar_starts_at', true); $timestamp = strtotime($start); $days = $timestamp === false ? null : max(0, (int) ceil(($timestamp - time()) / DAY_IN_SECONDS)); ?>
          <a class="registered-seminar-card" href="<?php the_permalink(); ?>"><div class="registered-seminar-icon"><?php dv_theme_icon('calendar'); ?></div><div class="registered-seminar-copy"><span>신청 완료</span><h3><?php the_title(); ?></h3><p><?php echo esc_html($start ?: '일정 안내 예정'); ?></p></div><?php if ($days !== null) : ?><strong class="seminar-countdown"><?php echo $days === 0 ? 'D-day' : 'D-' . esc_html((string) $days); ?></strong><?php endif; ?></a>
        <?php endwhile; ?></div><?php else : ?><div class="registered-empty"><?php dv_theme_icon('calendar'); ?><div><h3>신청한 세미나가 없습니다.</h3><p>외부 신청이 확인되면 참석 예정 일정과 남은 날짜가 이곳에 표시됩니다.</p></div><a class="text-link" href="<?php echo esc_url(home_url('/seminars/')); ?>">세미나 둘러보기</a></div><?php endif; wp_reset_postdata(); ?>
      </section>

      <section class="member-home-primary"><div class="section-heading"><div><h2>최근 공개된 영상</h2><p>새로 추가된 강의를 먼저 만나보세요.</p></div><a class="text-link" href="<?php echo esc_url(home_url('/videos/')); ?>">전체 영상</a></div>
      <?php $videos = dv_theme_recent('dv_video'); if ($videos->have_posts()) : ?><div class="content-grid"><?php while ($videos->have_posts()) : $videos->the_post(); get_template_part('parts/content-card'); endwhile; ?></div><?php else : ?><div class="empty-state compact"><h3>첫 번째 강의를 준비하고 있습니다.</h3><p>공개된 영상은 이곳에 차례로 모입니다.</p></div><?php endif; wp_reset_postdata(); ?></section>

      <div class="member-home-secondary">
        <?php foreach (['dv_material' => ['최신 자료', '최근 추가된 제품 참고 자료입니다.'], 'dv_seminar' => ['다가오는 세미나', '다음 배움의 일정을 확인하세요.'], 'dv_notice' => ['새 공지', '놓치지 말아야 할 새로운 소식입니다.']] as $type => $labels) : $info = dv_theme_types()[$type]; $items = dv_theme_recent($type, 3); ?>
        <section><div class="section-heading"><div><h2><?php echo esc_html($labels[0]); ?></h2><p><?php echo esc_html($labels[1]); ?></p></div><a class="text-link" href="<?php echo esc_url(home_url('/' . $info[0] . '/')); ?>">전체 보기</a></div>
        <?php if ($items->have_posts()) : ?><div class="<?php echo $type === 'dv_material' ? 'member-material-list' : 'content-list'; ?>"><?php while ($items->have_posts()) : $items->the_post(); get_template_part($type === 'dv_material' ? 'parts/member-material-row' : 'parts/content-card'); endwhile; ?></div><?php else : ?><p class="quiet-empty">공개된 <?php echo esc_html($info[2]); ?>가 아직 없습니다. 새로운 소식을 기다려 주세요.</p><?php endif; wp_reset_postdata(); ?></section>
        <?php endforeach; ?>
      </div>
    </section>
  <?php else : ?>
  <section class="home-intro shell">
    <div class="intro-copy">
      <h1>더 깊이 배우고,<br><em>다시 꺼내보다.</em></h1>
      <p class="intro-description">거래처 의료진을 위한 폐쇄형 아카이브.<br>웨비나 VOD와 원내 자료, 세미나 일정까지.</p>
      <a class="button button-teal" href="<?php echo esc_url(home_url('/login/')); ?>">로그인하고 둘러보기</a>
      <p class="intro-note"><?php dv_theme_icon('lock'); ?>면허·사업자 증빙 심사 후 승인된 회원만 이용할 수 있습니다.</p>
    </div>
    <figure class="home-hero-media" aria-hidden="true"><img class="home-hero-photo" src="<?php echo esc_url(get_template_directory_uri() . '/assets/images/home-seminar-hero.png'); ?>" width="1536" height="1024" alt="" decoding="async" fetchpriority="high"></figure>
    <div class="archive-directory" aria-label="아카이브 구성">
      <div class="directory-heading"><span>배움의 서가</span><span class="directory-wordmark" lang="en">The learning collection</span></div>
      <?php $descriptions = ['dv_video' => '라이브 이후 온디맨드 VOD 다시보기', 'dv_material' => 'POP·DID·SNS·학술 자료 라이브러리', 'dv_seminar' => '사전등록부터 라이브·아카이브까지', 'dv_notice' => '이용·보안·심의 안내 공지']; foreach (dv_theme_types() as $type => $info) : ?>
      <a class="directory-row" href="<?php echo esc_url(home_url('/' . $info[0] . '/')); ?>"><div class="directory-row-copy"><span class="directory-title"><?php echo esc_html($info[1]); ?></span><span class="directory-description"><?php echo esc_html($descriptions[$type]); ?></span></div><?php dv_theme_icon('arrow', 'directory-arrow'); ?></a>
      <?php endforeach; ?>
      <p class="directory-caption">승인 회원 전용 · 열람 기록과 워터마크로 보호됩니다.</p>
    </div>
  </section>

    <section class="public-guide shell"><div class="guide-lead"><h2>흩어져 있던 배움을,<br>하나의 흐름으로.</h2><p>웨비나를 다시 보고, 원내 자료를 찾고,<br>다음 세미나 사전등록까지 이어가세요.</p></div><div class="guide-copy"><p>Derma Vault는 거래처 병·의원 의료진을 위한 폐쇄형 교육 아카이브입니다. 회원가입 시 면허 또는 사업자 증빙을 제출하면 담당자가 1~2영업일 내 검토 후 승인합니다. 승인 후 영상·자료·공지·세미나 일정을 이용할 수 있습니다.</p><a class="text-link" href="<?php echo esc_url(home_url('/register/')); ?>">회원가입 신청하기</a><div class="membership-steps" aria-label="이용 절차"><span class="membership-step"><?php dv_theme_icon('user-add'); ?><span>증빙 제출</span></span><span class="membership-step"><?php dv_theme_icon('shield-check'); ?><span>1~2일 승인</span></span><span class="membership-step"><?php dv_theme_icon('archive'); ?><span>아카이브 이용</span></span></div></div></section>
  <?php endif; ?>
</main>
<?php get_footer(); ?>
