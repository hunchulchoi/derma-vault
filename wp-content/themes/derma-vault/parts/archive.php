<?php
defined('ABSPATH') || exit;
get_header();
$type = get_query_var('post_type');
$info = dv_theme_types()[is_string($type) ? $type : 'dv_video'] ?? dv_theme_types()['dv_video'];
global $wp_query;

$isCalendar = ($type === 'dv_seminar' && dv_theme_input('view') !== 'list');
?>
<main id="main" class="shell archive-page">
  <header class="page-heading">
    <div class="page-heading-row">
      <div class="page-heading-copy">
        <?php
        $heading_icons = ['dv_video' => 'video', 'dv_material' => 'file', 'dv_seminar' => 'calendar', 'dv_notice' => 'bell'];
        $heading_icon = $heading_icons[is_string($type) ? $type : 'dv_video'] ?? 'archive';
        ?>
        <div class="page-heading-title">
          <span class="page-heading-icon" aria-hidden="true"><?php dv_theme_icon($heading_icon); ?></span>
          <h1><?php echo esc_html($info[1]); ?></h1>
        </div>
        <p><?php echo esc_html($info[3]); ?></p>
      </div>
      <?php if ($type === 'dv_seminar') : ?>
        <div class="archive-view-tabs" role="tablist" aria-label="세미나 보기 방식">
          <a href="<?php echo esc_url(remove_query_arg(['view'])); ?>" class="view-tab <?php echo $isCalendar ? 'is-active' : ''; ?>" role="tab" aria-selected="<?php echo $isCalendar ? 'true' : 'false'; ?>">
            <?php dv_theme_icon('calendar'); ?>
            <span>달력으로 보기</span>
          </a>
          <a href="<?php echo esc_url(add_query_arg('view', 'list')); ?>" class="view-tab <?php echo ! $isCalendar ? 'is-active' : ''; ?>" role="tab" aria-selected="<?php echo ! $isCalendar ? 'true' : 'false'; ?>">
            <?php dv_theme_icon('list'); ?>
            <span>목록 보기</span>
          </a>
        </div>
      <?php endif; ?>
    </div>
  </header>
  <?php if ($isCalendar) : ?>
    <?php get_template_part('parts/seminar-calendar'); ?>
  <?php else : ?>
    <form class="archive-filters" role="search" method="get" action="<?php echo esc_url(home_url('/' . $info[0] . '/')); ?>">
      <?php dv_theme_search_field([
          'id' => 'archive-search',
          'name' => 'q',
          'type' => is_string($type) ? $type : 'dv_video',
          'label' => $info[2] . ' 검색',
          'placeholder' => '어떤 ' . $info[2] . '를 찾고 계신가요?',
          'value' => dv_theme_input('q'),
          'as_form' => false,
          'submit' => true,
      ]); ?>
      <div class="filter-controls">
      <?php if ($type === 'dv_video') : dv_theme_tax_select('dv_video_category', 'category', '주제'); elseif ($type === 'dv_material') : dv_theme_tax_select('dv_material_product', 'product', '제품'); dv_theme_tax_select('dv_material_type', 'format', '자료 유형'); elseif ($type === 'dv_seminar') : ?>
        <label class="filter-select">일정<select name="when"><option value="">전체 일정</option><option value="upcoming" <?php selected(dv_theme_input('when'), 'upcoming'); ?>>예정된 세미나</option><option value="past" <?php selected(dv_theme_input('when'), 'past'); ?>>지난 세미나</option></select></label>
      <?php elseif ($type === 'dv_notice') : ?><label class="filter-select">구분<select name="important"><option value="">전체 공지</option><option value="1" <?php selected(dv_theme_input('important'), '1'); ?>>중요 공지</option></select></label><?php endif; ?>
        <label class="filter-select">정렬<select name="sort"><option value="latest" <?php selected(dv_theme_input('sort'), 'latest'); ?>>최신 등록순</option><option value="oldest" <?php selected(dv_theme_input('sort'), 'oldest'); ?>>오래된 순</option></select></label>
        <button type="submit" class="button button-outline button-small">필터 적용</button><a class="filter-reset" href="<?php echo esc_url(home_url('/' . $info[0] . '/')); ?>">초기화</a>
      </div>
    </form>
    <div class="results-heading"><p><?php if (dv_theme_input('q') !== '') : ?><strong>“<?php echo esc_html(dv_theme_input('q')); ?>”</strong> 검색 결과 <?php else : ?>전체 <?php endif; ?><strong><?php echo esc_html(number_format_i18n((int) $wp_query->found_posts)); ?></strong>개</p><span>승인 회원 전용</span></div>
    <?php if (have_posts()) : ?><div class="<?php echo $type === 'dv_video' ? 'content-grid' : 'content-list'; ?>"><?php while (have_posts()) : the_post(); get_template_part('parts/content-card'); endwhile; ?></div>
    <?php the_posts_pagination(['mid_size' => 2, 'prev_text' => '이전', 'next_text' => '다음', 'screen_reader_text' => '결과 페이지']); ?>
    <?php else : ?><div class="empty-state"><?php dv_theme_icon('search'); ?><h2><?php echo dv_theme_input('q') !== '' ? '검색 결과가 없습니다.' : '아직 공개된 콘텐츠가 없습니다.'; ?></h2><p>검색어나 필터를 바꿔보세요.<br>새로 공개되는 콘텐츠는 이곳에서 확인할 수 있습니다.</p><a class="button button-outline" href="<?php echo esc_url(home_url('/' . $info[0] . '/')); ?>">전체 목록 보기</a></div><?php endif; ?>
  <?php endif; ?>
  <?php if ($type === 'dv_seminar') : ?>
    <?php get_template_part('parts/seminar-offcanvas'); ?>
  <?php endif; ?>
</main><?php get_footer(); ?>
