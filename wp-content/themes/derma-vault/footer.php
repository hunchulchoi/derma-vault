<?php defined('ABSPATH') || exit; ?>
<footer class="site-footer shell">
  <div class="footer-primary">
    <div><a class="brand" href="<?php echo esc_url(home_url('/')); ?>" aria-label="Derma Vault 홈"><?php dv_theme_brand(); ?></a><p>의료진의 배움을 잇는 아카이브.</p></div>
    <div class="footer-meta"><a href="<?php echo esc_url(home_url('/privacy/')); ?>">개인정보 안내</a><span>© <?php echo esc_html(wp_date('Y')); ?> Derma Vault</span></div>
  </div>
  <div class="footer-demo-notice">
    <p><strong>[시연용 가상 웹사이트 안내]</strong> 본 사이트는 피부과 원장 및 의료진 대상 회원제 콘텐츠 아카이브 기능 검증 및 시연을 위해 제작된 포트폴리오 데모 사이트입니다. 게시된 모든 제품, 웨비나 영상, 임상 자료 및 의료진 정보는 완전한 가상의 데이터이므로 이용에 착오 없으시기 바랍니다.</p>
  </div>
</footer>
<?php wp_footer(); ?></body></html>
