<?php defined('ABSPATH') || exit; $material_id = get_the_ID(); ?>
<section class="material-viewer" data-material-id="<?php echo esc_attr($material_id); ?>" aria-label="보호 자료 열람">
  <div class="material-intro"><?php dv_theme_icon('file'); ?><div><h2>자료 열람</h2><p>회원 권한을 확인한 후 자료를 엽니다.</p></div><button class="button button-teal" type="button" data-material-open>자료 열기 <?php dv_theme_icon(); ?></button></div>
  <p class="material-status" data-material-status role="status" aria-live="polite"></p>
  <iframe class="document-frame" data-material-frame title="보호 자료 보기" hidden referrerpolicy="no-referrer"></iframe>
  <?php if (get_post_meta($material_id, 'derma_download_allowed', true) === '1') : ?><a class="text-link" data-material-download hidden rel="noopener noreferrer" target="_blank">원본 파일 열기 (새 창) <?php dv_theme_icon(); ?></a><?php endif; ?>
  <noscript><p>자료를 열려면 브라우저에서 JavaScript를 사용하도록 설정해 주세요.</p></noscript>
</section>
