<?php
defined('ABSPATH') || exit;
$route = get_query_var('dv_page') ?: 'login';
$user = wp_get_current_user();
$status = is_user_logged_in() ? (string) get_user_meta($user->ID, 'derma_membership_status', true) : '';
get_header();
?>
<main id="main" class="shell <?php echo in_array($route, ['login', 'register'], true) ? 'auth-layout auth-route-' . esc_attr($route) : 'account-layout'; ?>">
<?php if (in_array($route, ['login', 'register'], true)) : ?>
<aside class="auth-aside"><img class="auth-hero-photo" src="<?php echo esc_url(get_template_directory_uri() . '/assets/images/login-learning-hero.png'); ?>" width="1122" height="1402" alt="" aria-hidden="true" decoding="async"><div class="auth-aside-copy"><h2>배움은 이어지고,<br>지식은 쌓입니다.</h2><p>거래처 의료진을 위한 폐쇄형 아카이브.<br>웨비나 VOD, 원내 자료, 세미나 일정을 한곳에서.</p></div><div class="auth-signature"><span>derma vault</span><p>승인 회원 전용 배움의 공간.</p></div></aside>
  <section class="auth-form-section">
  <?php if ($route === 'login') : ?>
    <?php $login_redirect = wp_validate_redirect(dv_theme_input('redirect_to'), home_url('/')); if ($login_redirect === '') { $login_redirect = home_url('/'); } ?>
    <h1>다시 만나 반갑습니다.</h1><p class="form-intro">가입한 이메일로 로그인해 주세요.</p>
    <?php if (dv_theme_input('dv_error') !== '') : ?><div class="form-error" role="alert"><?php if (dv_theme_input('dv_error') === 'staff') : ?>운영자 계정은 관리자 로그인 화면에서 추가 인증을 완료해 주세요. <a href="<?php echo esc_url(wp_login_url(admin_url())); ?>">관리자 로그인</a><?php else : echo dv_theme_input('dv_error') === 'expired' ? '로그인 화면이 만료되었습니다. 아래에서 다시 로그인해 주세요.' : '로그인하지 못했습니다. 이메일과 비밀번호를 확인하고 다시 시도해 주세요.'; endif; ?></div><?php endif; ?>

    <form method="post" action="<?php echo esc_url(home_url('/login/')); ?>" class="member-form">
      <?php wp_nonce_field('dv_login'); ?><input type="hidden" name="redirect_to" value="<?php echo esc_attr($login_redirect); ?>">
      <label for="email">이메일</label><input id="email" name="email" type="email" autocomplete="username" placeholder="name@clinic.co.kr" required>
      <label for="password">비밀번호</label><div class="password-field"><input id="password" name="password" type="password" autocomplete="current-password" required><button type="button" class="password-toggle" aria-controls="password" aria-pressed="false">표시</button></div>
      <div class="form-options"><label class="checkbox-label"><input type="checkbox" name="remember" value="1">로그인 유지</label><a href="<?php echo esc_url(wp_lostpassword_url()); ?>">비밀번호 찾기</a></div>
      <button class="button button-teal button-full" type="submit">로그인</button>
    </form><p class="form-switch">아직 회원이 아니신가요? <a href="<?php echo esc_url(home_url('/register/')); ?>">회원가입</a></p>
    <div class="demo-login-compact">
      <span class="demo-login-label">데모 테스트용</span>
      <form class="demo-login-form" method="post" action="<?php echo esc_url(home_url('/login/')); ?>">
        <?php wp_nonce_field('dv_demo_login'); ?>
        <input type="hidden" name="dv_demo_login" value="1">
        <input type="hidden" name="redirect_to" value="<?php echo esc_attr($login_redirect); ?>">
        <button class="button button-dark button-full demo-login-submit" type="submit"><?php dv_theme_icon('shield-check'); ?><span>데모 ID로 로그인</span></button>
      </form>
    </div>
  <?php else : ?>
    <h1>함께 배움을 이어가세요.</h1><p class="form-intro">거래처 의료진 확인 후 아카이브를 이용할 수 있는 폐쇄형 회원제입니다.<br>의사 면허 또는 병원 사업자등록증을 검토하며, 승인까지 통상 1~2영업일이 소요될 수 있습니다.<br>아래 항목은 모두 필수입니다.</p>
    <?php if (dv_theme_input('dv_error') !== '') : ?><div class="form-error" role="alert">가입 신청을 완료하지 못했습니다. 입력 내용과 파일 형식을 확인한 뒤 다시 신청해 주세요. 같은 이메일로 가입한 경우 로그인 화면에서 비밀번호를 찾을 수 있습니다.</div><?php endif; ?>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" enctype="multipart/form-data" class="member-form registration-form">
      <input type="hidden" name="action" value="dv_register"><?php wp_nonce_field('dv_register'); ?>
      <div class="form-grid"><div><label for="name">이름</label><input id="name" name="name" autocomplete="name" maxlength="80" required></div><div><label for="hospital">병원명</label><input id="hospital" name="hospital" autocomplete="organization" maxlength="150" required></div></div>
      <label for="email">이메일</label><input id="email" name="email" type="email" autocomplete="email" placeholder="name@clinic.co.kr" required>
      <label for="phone">휴대전화</label><input id="phone" name="phone" type="tel" autocomplete="tel-national" placeholder="010-1234-5678" required>
      <label for="password">비밀번호</label><div class="password-field"><input id="password" name="password" type="password" autocomplete="new-password" minlength="12" aria-describedby="password-help" required><button type="button" class="password-toggle" aria-controls="password" aria-pressed="false">표시</button></div><p id="password-help" class="form-hint">12자 이상으로 입력해 주세요.</p>
      <fieldset class="verification-fields"><legend>의료진 확인</legend><label for="identifier_type">증빙 유형</label><select id="identifier_type" name="identifier_type" required><option value="medical_license">의사 면허</option><option value="business_registration">사업자등록</option></select>
      <label for="identifier">면허번호 또는 사업자등록번호</label><input id="identifier" name="identifier" inputmode="numeric" autocomplete="off" required>
      <label for="evidence">증빙 서류</label><input id="evidence" name="evidence" type="file" accept="application/pdf,image/jpeg,image/png" aria-describedby="evidence-help" required><p id="evidence-help" class="form-hint">의사 면허증 또는 병원 사업자등록증 사본(PDF, JPG, PNG, 최대 10MB). 주민등록번호 등 불필요한 개인정보는 가린 후 제출해 주세요. 승인 전에는 보호 자료 열람이 제한됩니다.</p></fieldset>
      <label class="checkbox-label consent"><input name="privacy_consent" type="checkbox" value="1" required><span><a href="<?php echo esc_url(home_url('/privacy/')); ?>" target="_blank" rel="noopener">개인정보 수집·이용 안내 (새 창)</a>를 확인하고 동의합니다.</span></label>
      <button class="button button-teal button-full" type="submit">회원가입 신청</button>
    </form><p class="form-switch">이미 회원이신가요? <a href="<?php echo esc_url(home_url('/login/')); ?>">로그인</a></p>
  <?php endif; ?>
  </section>
<?php elseif ($route === 'pending') : ?>
  <section class="status-panel"><span class="status-symbol"><?php dv_theme_icon($status === 'rejected' ? 'lock' : 'check'); ?></span>
  <?php if (!is_user_logged_in()) : ?><h1><?php echo dv_theme_input('registered') === '1' ? '가입 신청을 접수했습니다.' : '회원 승인 상태를 확인하세요.'; ?></h1><p>담당자가 면허·사업자 증빙과 병원 정보를 확인한 뒤 이용을 승인합니다.<br>통상 1~2영업일이 소요될 수 있으며, 승인 전에는 자료 열람이 제한됩니다.<br>로그인하면 현재 승인 상태를 확인할 수 있습니다.</p><a class="button button-teal" href="<?php echo esc_url(home_url('/login/')); ?>">로그인하여 확인</a>
  <?php elseif ($status === 'rejected') : ?><h1>가입 정보를 다시 확인해 주세요.</h1><p>현재 회원 승인이 보류되었습니다.<br>아래 사유를 확인하고 거래처 담당자에게 문의해 주세요.</p><div class="status-reason"><?php echo esc_html(get_user_meta($user->ID, 'derma_membership_rejection_reason', true) ?: '제출한 정보 확인이 필요합니다.'); ?></div><a class="button button-outline" href="<?php echo esc_url(home_url('/profile/')); ?>">내 정보 확인</a>
  <?php elseif ($status === 'pending') : ?><h1>승인을 기다리고 있습니다.</h1><p><?php echo esc_html($user->display_name); ?>님의 가입 신청이 접수되었습니다.<br>운영팀이 증빙 서류를 검토 중이며, 통상 1~2영업일 후 아카이브를 이용할 수 있습니다.</p><div class="membership-steps"><span class="complete">가입 접수</span><strong>증빙·병원 확인</strong><span>이용 승인</span></div><a class="button button-outline" href="<?php echo esc_url(home_url('/pending/')); ?>">승인 상태 새로고침</a>
  <?php else : ?><h1>회원 확인이 필요합니다.</h1><p>아카이브를 이용할 수 있는 승인 상태가 아닙니다.<br>거래처 담당자에게 회원 확인을 요청해 주세요.</p><a class="button button-outline" href="<?php echo esc_url(home_url('/profile/')); ?>">내 정보 확인</a><?php endif; ?>
  </section>
<?php elseif ($route === 'profile') : ?>
  <section class="profile-panel"><div class="page-heading"><h1>내 정보</h1><p>가입 정보와 회원 상태를 확인하세요.</p></div><div class="profile-name"><h2><?php echo esc_html($user->display_name); ?>님</h2><span class="badge"><?php echo esc_html(['approved' => '승인 회원', 'pending' => '승인 대기', 'rejected' => '확인 필요'][$status] ?? '회원 확인 필요'); ?></span></div>
  <dl class="profile-details"><div><dt>이메일</dt><dd><?php echo esc_html($user->user_email); ?></dd></div><div><dt>병원명</dt><dd><?php echo esc_html(get_user_meta($user->ID, 'derma_hospital', true) ?: '등록된 정보 없음'); ?></dd></div><div><dt>휴대전화</dt><dd><?php echo esc_html(get_user_meta($user->ID, 'derma_phone', true) ?: '등록된 정보 없음'); ?></dd></div></dl><p class="form-hint">병원 또는 가입 정보 변경은 거래처 담당자에게 요청해 주세요.</p><div class="profile-actions"><a class="button button-outline" href="<?php echo esc_url(wp_lostpassword_url()); ?>">비밀번호 재설정</a><a class="text-link" href="<?php echo esc_url(wp_logout_url(home_url('/'))); ?>">로그아웃</a></div></section>
<?php else : ?>
  <article class="privacy-page prose"><h1>개인정보 수집·이용 안내</h1><p>Derma Vault는 회원 가입과 거래처 의료진 확인을 위해 아래 정보를 사용합니다.</p><h2>수집하는 정보</h2><p>이름, 병원명, 이메일, 휴대전화, 면허번호 또는 사업자등록번호, 증빙 서류, 개인정보 동의 여부를 수집합니다. 비밀번호는 WordPress의 비밀번호 보호 방식으로 저장됩니다.</p><h2>이용 목적</h2><p>회원 식별, 거래처 의료진 확인, 가입 승인과 서비스 이용에 필요한 안내를 위해 사용합니다. 보호 자료 열람 시 회원 정보와 열람 시각이 표시될 수 있으며 접근 기록이 저장됩니다.</p><h2>증빙 서류의 보관</h2><p>증빙 서류는 공개 미디어 라이브러리에 저장하지 않으며 제한된 저장소에서 관리합니다. 운영자가 설정한 보관 기간이 지나면 자동 삭제 대상이 됩니다. 회원 정보의 수정·삭제와 보관 기간 확인은 거래처 담당자에게 요청해 주세요.</p><h2>동의 거부</h2><p>개인정보 수집·이용에 동의하지 않을 수 있습니다. 필수 정보의 확인이 어려운 경우 회원 가입과 보호 콘텐츠 이용이 제한됩니다.</p><p class="form-hint">운영 주체의 명칭, 개인정보 담당 연락처와 상세 보유 기간은 운영자가 서비스 공개 전에 확정해야 합니다.</p><a class="text-link" href="<?php echo esc_url(home_url('/register/')); ?>">회원가입으로 돌아가기</a></article>
<?php endif; ?>
</main><?php get_footer(); ?>
