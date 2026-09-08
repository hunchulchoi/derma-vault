<?php
/**
 * Seminar Calendar View Template Part
 */
defined('ABSPATH') || exit;

$requestedMonth = dv_theme_input('month');
$cal = dv_theme_get_seminar_calendar_data($requestedMonth);
$baseUrl = home_url('/seminars/');
?>
<section class="seminar-calendar-wrap" aria-label="세미나 달력">
  <!-- Calendar Toolbar / Navigation -->
  <div class="calendar-toolbar">
    <div class="calendar-nav-controls">
      <a href="<?php echo esc_url(add_query_arg(['month' => $cal['prev_month']], $baseUrl)); ?>" class="calendar-nav-btn prev-btn" aria-label="이전 달 (<?php echo esc_attr($cal['prev_month']); ?>)">
        <?php dv_theme_icon('chevron-left'); ?>
        <span>이전 달</span>
      </a>
      <h2 class="calendar-current-month" aria-live="polite">
        <span class="month-num"><?php echo esc_html($cal['formatted_title']); ?></span>
      </h2>
      <a href="<?php echo esc_url(add_query_arg(['month' => $cal['next_month']], $baseUrl)); ?>" class="calendar-nav-btn next-btn" aria-label="다음 달 (<?php echo esc_attr($cal['next_month']); ?>)">
        <span>다음 달</span>
        <?php dv_theme_icon('chevron-right'); ?>
      </a>
    </div>

    <div class="calendar-toolbar-meta">
      <span class="calendar-event-count">
        이달의 세미나 <strong><?php echo esc_html((string) $cal['total_month_events']); ?></strong>건
      </span>
      <?php if (!empty($cal['my_registered_count'])) : ?>
        <span class="calendar-my-count">
          내 신청 <strong><?php echo esc_html((string) $cal['my_registered_count']); ?></strong>건
        </span>
      <?php endif; ?>
      <?php if (! $cal['is_current_month']) : ?>
        <a href="<?php echo esc_url(add_query_arg(['month' => $cal['current_month']], $baseUrl)); ?>" class="button button-outline button-small calendar-jump-today">
          오늘로 이동
        </a>
      <?php endif; ?>
    </div>
  </div>

  <!-- Calendar Grid Board -->
  <div class="calendar-board">
    <div class="calendar-weekdays" role="row">
      <div class="cal-weekday cal-sun" role="columnheader">일</div>
      <div class="cal-weekday" role="columnheader">월</div>
      <div class="cal-weekday" role="columnheader">화</div>
      <div class="cal-weekday" role="columnheader">수</div>
      <div class="cal-weekday" role="columnheader">목</div>
      <div class="cal-weekday" role="columnheader">금</div>
      <div class="cal-weekday cal-sat" role="columnheader">토</div>
    </div>

    <div class="calendar-grid" role="grid" aria-label="<?php echo esc_attr($cal['formatted_title']); ?> 달력">
      <?php
      $startDay = $cal['start_day_of_week'];
      $daysInMonth = $cal['days_in_month'];
      $prevMonthDays = (int) date('t', strtotime($cal['prev_month'] . '-01'));

      // 1. Leading padding cells from previous month
      for ($i = 0; $i < $startDay; $i++) {
          $prevDayNum = $prevMonthDays - ($startDay - 1 - $i);
          $prevDateStr = sprintf('%s-%02d', $cal['prev_month'], $prevDayNum);
          $prevEvents = $cal['events_by_date'][$prevDateStr] ?? [];
          ?>
          <div class="cal-cell cal-cell-muted is-past-day <?php echo ($i === 0) ? 'cal-sun' : ''; ?>" data-date="<?php echo esc_attr($prevDateStr); ?>">
            <div class="cell-header">
              <span class="cell-day-num"><?php echo esc_html((string) $prevDayNum); ?></span>
            </div>
            <?php if (!empty($prevEvents)) : ?>
              <span class="cell-dot-indicator" title="<?php echo count($prevEvents); ?>건의 세미나"></span>
            <?php endif; ?>
          </div>
          <?php
      }

      // 2. Current month days
      for ($d = 1; $d <= $daysInMonth; $d++) {
          $dateStr = sprintf('%s-%02d', $cal['year_month'], $d);
          $dayOfWeek = ($startDay + $d - 1) % 7;
          $isToday = ($dateStr === $cal['today']);
          $isPastDay = ($dateStr < $cal['today']);
          $events = $cal['events_by_date'][$dateStr] ?? [];
          $hasEvents = !empty($events);
          $hasMyRegistered = false;
          if ($hasEvents) {
              foreach ($events as $ev) {
                  if (!empty($ev['is_my_registered'])) {
                      $hasMyRegistered = true;
                      break;
                  }
              }
          }

          $classes = ['cal-cell'];
          if ($dayOfWeek === 0) $classes[] = 'cal-sun';
          if ($dayOfWeek === 6) $classes[] = 'cal-sat';
          if ($isToday) {
              $classes[] = 'is-today';
          } elseif ($isPastDay) {
              $classes[] = 'is-past-day';
          }
          if ($hasEvents) $classes[] = 'has-events';
          if ($hasMyRegistered) $classes[] = 'has-my-registered';
          ?>
          <div class="<?php echo esc_attr(implode(' ', $classes)); ?>" data-date="<?php echo esc_attr($dateStr); ?>" tabindex="0" role="gridcell" aria-label="<?php echo esc_attr($cal['month'] . '월 ' . $d . '일' . ($hasEvents ? ' 세미나 ' . count($events) . '건' . ($hasMyRegistered ? ' (신청 완료 세미나 포함)' : '') : '')); ?>">
            <div class="cell-header">
              <span class="cell-day-num"><?php echo esc_html((string) $d); ?></span>
              <?php if ($isToday) : ?>
                <span class="cell-today-pill">오늘</span>
              <?php endif; ?>
              <?php if ($hasEvents) : ?>
                <span class="cell-event-count-badge"><?php echo count($events); ?></span>
              <?php endif; ?>
            </div>

            <?php if ($hasEvents) : ?>
              <div class="cell-events-list">
                <?php foreach ($events as $ev) : $isMy = !empty($ev['is_my_registered']); ?>
                  <a href="<?php echo esc_url($ev['permalink']); ?>" class="cal-event-pill <?php echo $ev['is_past'] ? 'is-past' : 'is-upcoming'; ?><?php echo $isMy ? ' is-my-registered' : ''; ?>" title="<?php echo esc_attr(($isMy ? '[신청 완료] ' : '') . $ev['title'] . ' (' . $ev['time_range'] . ')'); ?>" data-seminar-open="<?php echo esc_attr((string) $ev['id']); ?>" data-seminar-url="<?php echo esc_url($ev['permalink']); ?>">
                    <span class="pill-time"><?php echo esc_html($ev['time']); ?></span>
                    <span class="pill-title"><?php echo esc_html($ev['title']); ?></span>
                    <?php if ($isMy) : ?>
                      <span class="pill-registered-tag">✓ 내 신청</span>
                    <?php elseif ($ev['has_rsvp']) : ?>
                      <span class="pill-rsvp-tag">RSVP</span>
                    <?php endif; ?>
                  </a>
                <?php endforeach; ?>
              </div>
              <div class="cell-mobile-indicator" aria-hidden="true">
                <span class="cell-mobile-dot<?php echo $hasMyRegistered ? ' dot-my-registered' : ''; ?>"></span>
                <span class="cell-mobile-text<?php echo $hasMyRegistered ? ' text-my-registered' : ''; ?>"><?php echo count($events); ?>건<?php echo $hasMyRegistered ? ' · 내 신청' : ''; ?></span>
              </div>
            <?php endif; ?>
          </div>
          <?php
      }

      // 3. Trailing padding cells from next month
      $totalCells = $startDay + $daysInMonth;
      $remaining = (7 - ($totalCells % 7)) % 7;
      for ($j = 1; $j <= $remaining; $j++) {
          $nextDateStr = sprintf('%s-%02d', $cal['next_month'], $j);
          $nextEvents = $cal['events_by_date'][$nextDateStr] ?? [];
          $dayOfWeek = ($totalCells + $j - 1) % 7;
          ?>
          <div class="cal-cell cal-cell-muted <?php echo ($dayOfWeek === 6) ? 'cal-sat' : ''; ?>" data-date="<?php echo esc_attr($nextDateStr); ?>">
            <div class="cell-header">
              <span class="cell-day-num"><?php echo esc_html((string) $j); ?></span>
            </div>
            <?php if (!empty($nextEvents)) : ?>
              <span class="cell-dot-indicator" title="<?php echo count($nextEvents); ?>건의 세미나"></span>
            <?php endif; ?>
          </div>
          <?php
      }
      ?>
    </div>
  </div>

  <!-- Detailed Agenda List for the Month -->
  <section class="calendar-agenda-section" aria-label="이달의 세미나 상세 일정">
    <div class="agenda-header">
      <div class="agenda-title-wrap">
        <h3 class="agenda-title"><?php echo esc_html($cal['formatted_title']); ?> 세미나 일정</h3>
        <span class="agenda-subtitle">총 <?php echo esc_html((string) $cal['total_month_events']); ?>개의 세미나가 예정되어 있습니다.</span>
      </div>
      <div class="agenda-legend" aria-hidden="true">
        <?php if (is_user_logged_in()) : ?>
          <span class="legend-item"><span class="legend-dot legend-my-registered"></span> 내가 신청한 세미나</span>
        <?php endif; ?>
        <span class="legend-item"><span class="legend-dot legend-rsvp"></span> 사전등록 가능</span>
        <span class="legend-item"><span class="legend-dot legend-upcoming"></span> 진행 예정</span>
        <span class="legend-item"><span class="legend-dot legend-past"></span> 종료 / VOD</span>
      </div>
    </div>

    <?php if (!empty($cal['month_events'])) : ?>
      <div class="agenda-list">
        <?php foreach ($cal['month_events'] as $ev) : $isMy = !empty($ev['is_my_registered']); ?>
          <article class="agenda-card <?php echo $ev['is_past'] ? 'is-past' : 'is-upcoming'; ?><?php echo $isMy ? ' is-my-registered' : ''; ?>" id="seminar-<?php echo esc_attr((string) $ev['id']); ?>" data-event-date="<?php echo esc_attr(substr($ev['starts_at'], 0, 10)); ?>">
            <div class="agenda-date-box">
              <span class="agenda-date-text"><?php echo esc_html($ev['date_formatted']); ?></span>
              <strong class="agenda-time-text"><?php echo esc_html($ev['time_range']); ?></strong>
            </div>

            <div class="agenda-content">
              <div class="agenda-badge-row">
                <?php if ($isMy) : ?>
                  <span class="badge badge-my-registered"><?php dv_theme_icon('check'); ?> 내가 신청한 세미나</span>
                <?php endif; ?>
                <?php if ($ev['has_rsvp']) : ?>
                  <span class="badge badge-rsvp">사전등록(RSVP) 가능</span>
                <?php elseif (! $ev['is_past']) : ?>
                  <span class="badge badge-upcoming">진행 예정</span>
                <?php else : ?>
                  <span class="badge badge-past">종료 · VOD 아카이브</span>
                <?php endif; ?>
                <span class="agenda-location-badge"><span class="agenda-loc-tag">장소</span> <?php echo esc_html($ev['location']); ?></span>
              </div>
              <h4 class="agenda-card-title">
                <a href="<?php echo esc_url($ev['permalink']); ?>" data-seminar-open="<?php echo esc_attr((string) $ev['id']); ?>" data-seminar-url="<?php echo esc_url($ev['permalink']); ?>"><?php echo esc_html($ev['title']); ?></a>
              </h4>
            </div>

            <div class="agenda-actions">
              <?php if ($isMy) : ?>
                <span class="registered-status-tag" title="참석 신청이 완료되었습니다">
                  <?php dv_theme_icon('check'); ?>
                  <span>신청 완료</span>
                </span>
              <?php elseif ($ev['has_rsvp']) : ?>
                <a class="button button-teal button-small" href="<?php echo esc_url($ev['registration_url']); ?>" target="_blank" rel="noopener noreferrer">
                  <span>사전등록 신청</span>
                  <span class="screen-reader-text">(새 창)</span>
                </a>
              <?php endif; ?>
              <a class="button button-outline button-small" href="<?php echo esc_url($ev['permalink']); ?>" data-seminar-open="<?php echo esc_attr((string) $ev['id']); ?>" data-seminar-url="<?php echo esc_url($ev['permalink']); ?>">
                <span>상세 안내</span>
              </a>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php else : ?>
      <div class="calendar-empty-month">
        <div class="empty-icon-wrap"><?php dv_theme_icon('calendar'); ?></div>
        <h4>이달에 등록된 세미나 일정이 없습니다.</h4>
        <p>이전 달 또는 다음 달의 세미나 일정을 확인해 보세요.</p>
        <div class="empty-actions">
          <a href="<?php echo esc_url(add_query_arg(['month' => $cal['current_month']], $baseUrl)); ?>" class="button button-outline button-small">이번 달(오늘)로 이동</a>
          <a href="<?php echo esc_url(add_query_arg('view', 'list', $baseUrl)); ?>" class="button button-teal button-small">세미나 목록 보기</a>
        </div>
      </div>
    <?php endif; ?>
  </section>
</section>
