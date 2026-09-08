<?php
defined('ABSPATH') || exit;
$material_id = get_the_ID();
$file_info = dv_theme_material_info($material_id);
?>
<section class="material-viewer" data-material-id="<?php echo esc_attr($material_id); ?>"<?php echo dv_theme_input('open') === '1' ? ' data-material-autostart' : ''; ?><?php echo dv_theme_input('download') === '1' ? ' data-material-autodownload' : ''; ?> aria-label="보호 자료 열람 및 다운로드">
  <div class="material-file-card">
    <div class="material-file-header">
      <div class="material-file-icon-box is-<?php echo esc_attr($file_info['is_image'] ? 'image' : 'pdf'); ?>">
        <?php dv_theme_icon($file_info['icon']); ?>
        <span class="file-format-tag"><?php echo esc_html($file_info['ext']); ?></span>
      </div>
      <div class="material-file-meta-wrap">
        <strong class="material-filename"><?php echo esc_html($file_info['filename']); ?></strong>
        <div class="material-file-spec">
          <span class="spec-item"><span class="spec-label">형식:</span> <?php echo esc_html($file_info['format']); ?></span>
          <span class="spec-divider">·</span>
          <span class="spec-item"><span class="spec-label">용량:</span> <?php echo esc_html($file_info['filesize']); ?></span>
          <span class="spec-divider">·</span>
          <span class="spec-item spec-verified">심의 완료 원본 규격</span>
        </div>
      </div>
    </div>
    <div class="material-actions">
      <button class="button button-teal" type="button" data-material-open>자료 열기</button>
      <?php if ($file_info['download_allowed']) : ?>
      <button class="button button-outline" type="button" data-material-download-trigger><?php dv_theme_icon('download'); ?> <span>자료 다운로드</span></button>
      <?php endif; ?>
    </div>
  </div>
  <p class="material-status" data-material-status role="status" aria-live="polite"></p>
  <iframe class="document-frame" data-material-frame title="보호 자료 보기" hidden referrerpolicy="no-referrer"></iframe>
  <?php if ($file_info['download_allowed']) : ?><div class="material-download-wrap"><a class="button button-teal button-small material-download-ready" data-material-download hidden rel="noopener noreferrer" target="_blank"><?php dv_theme_icon('download'); ?> <span>파일 다운로드 (새 창)</span></a></div><?php endif; ?>
  <p class="form-hint material-compliance">심의 완료본 원본 규격으로만 사용해 주세요. 텍스트·이미지 임의 수정 배포, 화면 캡처·녹화·외부 무단 공유는 금지됩니다. 열람 및 다운로드 기록이 저장됩니다.</p>
  <noscript><p>자료를 열거나 다운로드하려면 브라우저에서 JavaScript를 사용하도록 설정해 주세요.</p></noscript>
</section>
