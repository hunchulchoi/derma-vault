<?php
defined('ABSPATH') || exit;
$materialId = get_the_ID();
$fileInfo = dv_theme_material_info($materialId);
$views = absint((string) get_post_meta($materialId, 'derma_view_count', true));
$openUrl = add_query_arg('open', '1', get_permalink($materialId));
$isNew = dv_theme_is_unseen_new($materialId);
?>
<article class="member-material-row<?php echo $isNew ? ' is-new' : ''; ?>">
  <a href="<?php echo esc_url($openUrl); ?>">
    <span class="member-material-icon is-<?php echo esc_attr($fileInfo['is_image'] ? 'image' : 'pdf'); ?>"><?php dv_theme_icon($fileInfo['icon']); ?></span>
    <span class="member-material-copy">
      <strong><?php the_title(); ?><?php if ($isNew) : ?> <span class="badge badge-new">NEW</span><?php endif; ?></strong>
      <span class="member-material-meta">
        <span class="member-material-file">
          <span class="member-material-filename"><?php echo esc_html($fileInfo['filename']); ?></span>
          <?php if (!empty($fileInfo['filesize'])) : ?>
            <span class="file-size-badge"><?php echo esc_html($fileInfo['filesize']); ?></span>
          <?php endif; ?>
        </span>
        <span class="member-material-sep" aria-hidden="true">·</span>
        <time datetime="<?php echo esc_attr(get_the_date('c')); ?>" title="<?php echo esc_attr(get_the_date('Y.m.d')); ?>"><?php echo esc_html(dv_theme_relative_time()); ?></time>
        <span class="member-material-sep" aria-hidden="true">·</span>
        <span>열람 <?php echo esc_html(number_format_i18n($views)); ?>회</span>
      </span>
    </span>
  </a>
</article>
