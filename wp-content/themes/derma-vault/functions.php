<?php
/** Theme presentation, guarded routes, and member sign-in. */
defined('ABSPATH') || exit;

function dv_theme_types(): array
{
    return [
        'dv_video' => ['videos', '영상 아카이브', '영상', '웨비나 다시보기와 온디맨드 VOD를 모았습니다.'],
        'dv_material' => ['materials', '자료 라이브러리', '자료', 'POP·DID·SNS·학술 자료를 제품별로 찾아보세요.'],
        'dv_seminar' => ['seminars', '세미나 일정', '세미나', '사전등록부터 라이브, 아카이브까지 이어집니다.'],
        'dv_notice' => ['notices', '공지사항', '공지', '이용·보안·심의 안내를 확인하세요.'],
    ];
}

function dv_theme_type_icons(): array
{
    return [
        'dv_video' => 'video',
        'dv_material' => 'file',
        'dv_seminar' => 'calendar',
        'dv_notice' => 'bell',
    ];
}

function dv_theme_breadcrumb_items(): array
{
    $route = (string) get_query_var('dv_page');
    if (is_front_page() && $route === '') {
        return [];
    }

    $items = [['label' => '홈', 'url' => home_url('/'), 'icon' => 'home']];
    $routeTitles = [
        'login' => '로그인',
        'register' => '회원가입',
        'pending' => '회원 승인 안내',
        'profile' => '내 정보',
        'privacy' => '개인정보 안내',
    ];
    $routeIcons = [
        'login' => 'login',
        'register' => 'user-add',
        'pending' => 'shield-check',
        'profile' => 'user',
        'privacy' => 'lock',
    ];

    if (isset($routeTitles[$route])) {
        $items[] = ['label' => $routeTitles[$route], 'url' => '', 'icon' => $routeIcons[$route]];
        return $items;
    }

    $typeIcons = dv_theme_type_icons();
    foreach (dv_theme_types() as $type => $info) {
        if (is_post_type_archive($type)) {
            $items[] = ['label' => $info[1], 'url' => '', 'icon' => $typeIcons[$type]];
            return $items;
        }
    }

    $postType = get_post_type();
    $types = dv_theme_types();
    if (is_singular() && is_string($postType) && isset($types[$postType])) {
        $items[] = ['label' => $types[$postType][1], 'url' => home_url('/' . $types[$postType][0] . '/'), 'icon' => $typeIcons[$postType]];
        $items[] = ['label' => get_the_title(), 'url' => '', 'icon' => ''];
        return $items;
    }

    if (is_search()) {
        $items[] = ['label' => '통합 검색', 'url' => '', 'icon' => 'search'];
    } elseif (is_404()) {
        $items[] = ['label' => '페이지를 찾을 수 없습니다', 'url' => '', 'icon' => ''];
    }

    return count($items) > 1 ? $items : [];
}

function dv_theme_breadcrumbs(): void
{
    $items = dv_theme_breadcrumb_items();
    if ($items === []) {
        return;
    }

    echo '<nav class="breadcrumbs shell" aria-label="현재 위치"><ol>';
    $last = count($items) - 1;
    foreach ($items as $index => $item) {
        echo '<li>';
        if ($index !== $last && $item['url'] !== '') {
            echo '<a href="' . esc_url($item['url']) . '">';
        } else {
            echo '<span aria-current="page">';
        }
        if ($item['icon'] !== '') {
            dv_theme_icon($item['icon'], 'breadcrumb-icon');
        }
        echo esc_html($item['label']);
        if ($index !== $last && $item['url'] !== '') {
            echo '</a>';
        } else {
            echo '</span>';
        }
        echo '</li>';
    }
    echo '</ol></nav>';
}
add_action('after_setup_theme', static function (): void {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('html5', ['search-form', 'gallery', 'caption', 'style', 'script']);
});
function dv_theme_brand(): void
{
    $mark = get_template_directory_uri() . '/assets/brand/logo-mark.svg';
    echo '<img class="brand-mark" src="' . esc_url($mark) . '" width="40" height="40" alt="" aria-hidden="true">';
    echo '<span class="brand-word"><strong>derma</strong><span>vault</span><i aria-hidden="true"></i></span>';
}
add_action('wp_head', static function (): void {
    $base = get_template_directory_uri() . '/assets/brand/';
    echo '<link rel="icon" href="' . esc_url($base . 'favicon.svg') . '" type="image/svg+xml">';
    echo '<link rel="icon" href="' . esc_url($base . 'favicon-32.png') . '" type="image/png" sizes="32x32">';
    echo '<link rel="apple-touch-icon" href="' . esc_url($base . 'apple-touch-icon.png') . '" sizes="180x180">';
}, 2);
add_filter('show_admin_bar', static fn (bool $show): bool => $show && current_user_can('edit_posts'));
add_action('wp_enqueue_scripts', static function (): void {
    $uri = get_template_directory_uri();
    wp_enqueue_style('dv-tokens', $uri . '/assets/css/tokens.css', [], '1.1.2');
    wp_enqueue_style('dv-app', $uri . '/assets/css/app.css', ['dv-tokens'], '1.6.12');
    wp_enqueue_script('dv-app', $uri . '/assets/js/app.js', [], '1.2.1', ['in_footer' => true, 'strategy' => 'defer']);
    wp_localize_script('dv-app', 'dermaVault', [
        'restUrl' => esc_url_raw(rest_url('derma-vault/v1/')),
        'nonce' => wp_create_nonce('wp_rest'),
        'approved' => dv_theme_approved(),
        'loginUrl' => home_url('/login/'),
    ]);
});
add_filter('register_post_type_args', static function (array $args, string $type): array {
    $types = dv_theme_types();
    if (isset($types[$type])) {
        $args['publicly_queryable'] = true;
        $args['has_archive'] = $types[$type][0];
        $args['rewrite'] = ['slug' => $types[$type][0], 'with_front' => false];
        $args['query_var'] = true;
    }
    return $args;
}, 10, 2);
function dv_theme_routes(): void
{
    add_rewrite_rule('^(login|register|pending|profile|privacy)/?$', 'index.php?dv_page=$matches[1]', 'top');
}
add_action('init', 'dv_theme_routes');
add_filter('query_vars', static function (array $vars): array { $vars[] = 'dv_page'; return $vars; });
add_action('after_switch_theme', static function (): void { dv_theme_routes(); flush_rewrite_rules(); });
add_filter('template_include', static function (string $template): string {
    return get_query_var('dv_page') ? get_template_directory() . '/page-auth.php' : $template;
});
add_filter('pre_get_document_title', static function (string $title): string {
    $titles = ['login' => '로그인', 'register' => '회원가입', 'pending' => '회원 승인 안내', 'profile' => '내 정보', 'privacy' => '개인정보 안내'];
    $route = get_query_var('dv_page');
    return isset($titles[$route]) ? $titles[$route] . ' · Derma Vault' : $title;
});
function dv_theme_approved(): bool
{
    return is_user_logged_in() && class_exists('DermaVault\\Plugin')
        && \DermaVault\Plugin::accessPolicy()->canViewProtectedContent(get_current_user_id());
}
function dv_theme_input(string $key): string
{
    $value = $_GET[$key] ?? '';
    return is_string($value) ? sanitize_text_field(wp_unslash($value)) : '';
}
function dv_theme_visible(int $id): bool
{
    foreach (['derma_visible_from', 'derma_visible_until'] as $key) {
        $value = (string) get_post_meta($id, $key, true);
        if ($value === '') { continue; }
        $date = strtotime($value);
        if ($date === false || ($key === 'derma_visible_from' && $date > time()) || ($key === 'derma_visible_until' && $date < time())) { return false; }
    }
    return true;
}
add_action('template_redirect', static function (): void {
    $route = get_query_var('dv_page');
    $protected = is_post_type_archive(array_keys(dv_theme_types())) || is_singular(array_keys(dv_theme_types())) || is_search();
    if ($route || $protected || is_user_logged_in()) { nocache_headers(); }
    if ($route) { status_header(200); }
    if ($route === 'profile' && !is_user_logged_in()) { wp_safe_redirect(add_query_arg('redirect_to', home_url('/profile/'), home_url('/login/'))); exit; }
    if ($protected && !dv_theme_approved()) {
        $request = isset($_SERVER['REQUEST_URI']) ? wp_unslash($_SERVER['REQUEST_URI']) : '/';
        $destination = is_user_logged_in() ? home_url('/pending/') : add_query_arg('redirect_to', home_url($request), home_url('/login/'));
        wp_safe_redirect($destination); exit;
    }
    if (is_singular(array_keys(dv_theme_types())) && !dv_theme_visible(get_queried_object_id())) {
        global $wp_query;
        $wp_query->set_404();
        status_header(404);
    }
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && !empty($_POST['dv_demo_login'])) {
        if (!isset($_POST['_wpnonce']) || !is_string($_POST['_wpnonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_wpnonce'])), 'dv_demo_login')) {
            wp_safe_redirect(add_query_arg('dv_error', 'expired', home_url('/login/')));
            exit;
        }
        $demoUser = get_user_by('login', 'dv-demo-member');
        if (!$demoUser) {
            $demoUser = get_user_by('email', 'demo-member@example.invalid');
        }
        if ($demoUser) {
            update_user_meta($demoUser->ID, 'derma_membership_status', 'approved');
            wp_clear_auth_cookie();
            wp_set_current_user($demoUser->ID);
            wp_set_auth_cookie($demoUser->ID, true, is_ssl());
            do_action('wp_login', $demoUser->user_login, $demoUser);
            $redirect = isset($_POST['redirect_to']) && is_string($_POST['redirect_to']) ? wp_validate_redirect(wp_unslash($_POST['redirect_to']), home_url('/')) : home_url('/');
            if ($redirect === '' || str_contains($redirect, '/login/')) {
                $redirect = home_url('/');
            }
            wp_safe_redirect($redirect);
            exit;
        }
    }
    if ($route === 'login' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        if (!isset($_POST['_wpnonce']) || !is_string($_POST['_wpnonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_wpnonce'])), 'dv_login')) { wp_safe_redirect(add_query_arg('dv_error', 'expired', home_url('/login/'))); exit; }
        $email = isset($_POST['email']) && is_string($_POST['email']) ? sanitize_email(wp_unslash($_POST['email'])) : '';
        $password = isset($_POST['password']) && is_string($_POST['password']) ? wp_unslash($_POST['password']) : '';
        // Staff must finish WordPress's native login flow, including its MFA challenge.
        $candidate = get_user_by('email', $email);
        if ($candidate && user_can($candidate, 'edit_posts')) {
            $authenticated = wp_authenticate($email, $password);
            wp_safe_redirect(add_query_arg('dv_error', is_wp_error($authenticated) ? 'login' : 'staff', home_url('/login/')));
            exit;
        }
        $user = wp_signon(['user_login' => $email, 'user_password' => $password, 'remember' => !empty($_POST['remember'])], is_ssl());
        if (is_wp_error($user)) { wp_safe_redirect(add_query_arg('dv_error', 'login', home_url('/login/'))); exit; }
        wp_set_current_user($user->ID);
        $redirect = isset($_POST['redirect_to']) && is_string($_POST['redirect_to']) ? wp_validate_redirect(wp_unslash($_POST['redirect_to']), home_url('/')) : home_url('/');
        if ($redirect === '') { $redirect = home_url('/'); }
        wp_safe_redirect(dv_theme_approved() ? $redirect : home_url('/pending/')); exit;
    }
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && !empty($_POST['dv_action']) && $_POST['dv_action'] === 'toggle_seminar_registration') {
        $isAjax = wp_doing_ajax()
            || (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
            || (isset($_SERVER['HTTP_ACCEPT']) && str_contains($_SERVER['HTTP_ACCEPT'], 'application/json'))
            || !empty($_POST['ajax']);

        if (!is_user_logged_in() || !dv_theme_approved()) {
            if ($isAjax) {
                wp_send_json_error(['message' => '로그인 또는 승인이 필요합니다.'], 403);
            }
            wp_safe_redirect(home_url('/seminars/'));
            exit;
        }
        $seminarId = absint($_POST['seminar_id'] ?? 0);
        if (!isset($_POST['_wpnonce']) || !is_string($_POST['_wpnonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_wpnonce'])), 'dv_toggle_seminar_' . $seminarId)) {
            if ($isAjax) {
                wp_send_json_error(['message' => '세션이 만료되었습니다. 새로고침 후 다시 시도해 주세요.'], 403);
            }
            wp_safe_redirect(add_query_arg('dv_error', 'expired', wp_get_referer() ?: home_url('/seminars/')));
            exit;
        }
        if ($seminarId > 0 && get_post_type($seminarId) === 'dv_seminar') {
            $userId = get_current_user_id();
            $ids = dv_theme_get_user_registered_seminar_ids($userId);
            $key = array_search($seminarId, $ids, true);
            if ($key !== false) {
                unset($ids[$key]);
                $ids = array_values($ids);
                $status = 'cancelled';
            } else {
                $ids[] = $seminarId;
                $status = 'registered';
            }
            update_user_meta($userId, 'derma_registered_seminar_ids', $ids);
            if ($isAjax) {
                wp_send_json_success([
                    'status' => $status,
                    'is_registered' => ($status === 'registered'),
                    'seminar_id' => $seminarId,
                    'registered_count' => count($ids),
                    'new_nonce' => wp_create_nonce('dv_toggle_seminar_' . $seminarId),
                ]);
                exit;
            }
            $dest = wp_get_referer() ?: get_permalink($seminarId);
            wp_safe_redirect(add_query_arg('seminar_reg', $status, $dest));
            exit;
        }
    }
    if (in_array($route, ['login', 'register', 'pending'], true) && dv_theme_approved()) { wp_safe_redirect(home_url('/')); exit; }
}, 5);
function dv_theme_period_query(): array
{
    $clauses = ['relation' => 'AND'];
    foreach (['derma_visible_from' => '<=', 'derma_visible_until' => '>='] as $key => $compare) {
        $clauses[] = ['relation' => 'OR', ['key' => $key, 'compare' => 'NOT EXISTS'], ['key' => $key, 'value' => ''], ['key' => $key, 'value' => gmdate('Y-m-d H:i:s'), 'compare' => $compare, 'type' => 'DATETIME']];
    }
    return $clauses;
}
add_action('pre_get_posts', static function (WP_Query $query): void {
    if (is_admin() || !$query->is_main_query()) { return; }
    if (!$query->is_post_type_archive(array_keys(dv_theme_types())) && !$query->is_search()) { return; }
    $query->set('post_status', 'publish');
    $query->set('posts_per_page', 9);
    if (!dv_theme_approved()) { $query->set('post__in', [0]); return; }
    if ($query->is_search()) { $query->set('post_type', array_keys(dv_theme_types())); }
    $query->set('meta_query', dv_theme_period_query());
    $direction = dv_theme_input('sort') === 'oldest' ? 'ASC' : 'DESC';
    $query->set('orderby', dv_theme_input('q') === '' ? ['date' => $direction, 'ID' => $direction] : 'date');
    $query->set('order', $direction);
    if (dv_theme_input('q') !== '') {
        $query->set('s', dv_theme_input('q'));
        // Archive searches retain their archive template while using the protected metadata index.
        if (function_exists('relevanssi_do_query')) { $query->set('relevanssi', true); }
    }
    $tax = ['relation' => 'AND'];
    foreach (['category' => 'dv_video_category', 'product' => 'dv_material_product', 'format' => 'dv_material_type'] as $key => $taxonomy) {
        if (dv_theme_input($key) !== '') { $tax[] = ['taxonomy' => $taxonomy, 'field' => 'slug', 'terms' => dv_theme_input($key)]; }
    }
    if (count($tax) > 1) { $query->set('tax_query', $tax); }
    $meta = $query->get('meta_query');
    if ($query->get('post_type') === 'dv_notice' && dv_theme_input('important') === '1') { $meta[] = ['key' => 'derma_is_important', 'value' => '1']; }
    if ($query->get('post_type') === 'dv_seminar' && in_array(dv_theme_input('when'), ['upcoming', 'past'], true)) {
        $meta[] = ['key' => 'derma_seminar_starts_at', 'value' => gmdate('Y-m-d H:i:s'), 'compare' => dv_theme_input('when') === 'past' ? '<' : '>=', 'type' => 'DATETIME'];
    }
    $query->set('meta_query', $meta);
});
function dv_theme_recent(string $type, int $limit = 3): WP_Query
{
    return new WP_Query(['post_type' => $type, 'post_status' => 'publish', 'posts_per_page' => $limit, 'no_found_rows' => true, 'post__in' => dv_theme_approved() ? [] : [0], 'meta_query' => dv_theme_period_query()]);
}
function dv_theme_get_user_registered_seminar_ids(?int $userId = null): array
{
    if ($userId === null) {
        $userId = get_current_user_id();
    }
    if ($userId <= 0) {
        return [];
    }
    $stored = get_user_meta($userId, 'derma_registered_seminar_ids', true);
    $ids = is_array($stored) ? $stored : preg_split('/\s*,\s*/', (string) $stored);

    return array_values(array_unique(array_filter(array_map('absint', $ids ?: []))));
}

function dv_theme_is_seminar_registered(int $seminarId, ?int $userId = null): bool
{
    return in_array($seminarId, dv_theme_get_user_registered_seminar_ids($userId), true);
}

function dv_theme_registered_seminars(int $userId, int $limit = 2): WP_Query
{
    $ids = dv_theme_get_user_registered_seminar_ids($userId);

    return new WP_Query([
        'post_type' => 'dv_seminar',
        'post_status' => 'publish',
        'posts_per_page' => $limit,
        'no_found_rows' => true,
        'post__in' => $ids ?: [0],
        'orderby' => 'meta_value',
        'meta_key' => 'derma_seminar_starts_at',
        'order' => 'ASC',
        'meta_query' => [
            ['key' => 'derma_seminar_starts_at', 'value' => gmdate('Y-m-d H:i:s'), 'compare' => '>=', 'type' => 'DATETIME'],
        ],
    ]);
}

function dv_theme_format_file_size(int $bytes): string
{
    if ($bytes < 1) {
        return '용량 정보 없음';
    }

    if ($bytes < 1024 * 1024) {
        return number_format($bytes / 1024, 1) . ' KB';
    }

    return number_format($bytes / (1024 * 1024), 1) . ' MB';
}

function dv_theme_search_query_string(): string
{
    $q = dv_theme_input('q');
    if ($q !== '') {
        return $q;
    }

    return is_search() ? trim((string) get_search_query(false)) : '';
}

/** Escaped title/text with search-term <mark> when a query is active. */
function dv_theme_highlight_search(string $text): string
{
    $query = dv_theme_search_query_string();
    if ($text === '' || $query === '') {
        return esc_html($text);
    }

    if (function_exists('relevanssi_highlight_terms')) {
        $highlighted = relevanssi_highlight_terms($text, $query);

        return wp_kses($highlighted, [
            'mark' => ['class' => true],
            'strong' => ['class' => true],
            'em' => ['class' => true],
            'span' => ['class' => true, 'style' => true],
        ]);
    }

    $escaped = esc_html($text);
    $pattern = '/' . preg_quote($query, '/') . '/iu';
    $replaced = preg_replace($pattern, '<mark class="search-hit">$0</mark>', $escaped);

    return is_string($replaced) ? $replaced : $escaped;
}

/** Seminar list time only, e.g. "16:00까지" or "14:00". */
function dv_theme_seminar_time_range(string $startsAt, string $endsAt = ''): string
{
    $startTs = strtotime($startsAt);
    if ($startTs === false) {
        return '';
    }

    $endTs = $endsAt !== '' ? strtotime($endsAt) : false;
    if ($endTs !== false) {
        return wp_date('H:i', $endTs) . '까지';
    }

    return wp_date('H:i', $startTs);
}

/** Relative time for list cards only. Korean labels, absolute date on detail. */
function dv_theme_relative_time(?int $timestamp = null): string
{
    $from = $timestamp ?? (int) get_the_time('U');
    if ($from < 1) {
        return get_the_date('Y.m.d');
    }

    $now = (int) current_time('timestamp');
    if ($from > $now) {
        return wp_date('Y.m.d', $from);
    }

    $diff = $now - $from;
    if ($diff < MINUTE_IN_SECONDS) {
        return '방금 전';
    }
    if ($diff < HOUR_IN_SECONDS) {
        return (string) (int) floor($diff / MINUTE_IN_SECONDS) . '분 전';
    }
    if ($diff < DAY_IN_SECONDS) {
        return (string) (int) floor($diff / HOUR_IN_SECONDS) . '시간 전';
    }

    $fromDay = wp_date('Y-m-d', $from);
    $yesterday = wp_date('Y-m-d', $now - DAY_IN_SECONDS);
    if ($fromDay === $yesterday) {
        return '어제';
    }

    if ($diff < WEEK_IN_SECONDS) {
        return (string) (int) floor($diff / DAY_IN_SECONDS) . '일 전';
    }
    if ($diff < 30 * DAY_IN_SECONDS) {
        return (string) max(1, (int) floor($diff / WEEK_IN_SECONDS)) . '주 전';
    }
    if ($diff < YEAR_IN_SECONDS) {
        return (string) max(1, (int) floor($diff / (30 * DAY_IN_SECONDS))) . '달 전';
    }

    return (string) max(1, (int) floor($diff / YEAR_IN_SECONDS)) . '년 전';
}

/**
 * NEW badge: published within 12 hours and current viewer has not opened detail yet.
 */
function dv_theme_is_unseen_new(int $postId, int $windowSeconds = 12 * HOUR_IN_SECONDS): bool
{
    if ($postId < 1) {
        return false;
    }

    $published = (int) get_post_time('U', false, $postId);
    if ($published < 1) {
        return false;
    }

    $now = (int) current_time('timestamp');
    if ($published > $now || ($now - $published) > $windowSeconds) {
        return false;
    }

    $userId = get_current_user_id();
    if ($userId < 1) {
        return true;
    }

    $seen = get_user_meta($userId, 'derma_seen_posts', true);

    return ! (is_array($seen) && isset($seen[(string) $postId]));
}

function dv_theme_mark_content_seen(int $postId): void
{
    $userId = get_current_user_id();
    if ($userId < 1 || $postId < 1) {
        return;
    }

    $seen = get_user_meta($userId, 'derma_seen_posts', true);
    if (! is_array($seen)) {
        $seen = [];
    }

    $seen[(string) $postId] = time();
    $cutoff = time() - (14 * DAY_IN_SECONDS);
    $seen = array_filter(
        $seen,
        static fn ($value): bool => is_numeric($value) && (int) $value >= $cutoff,
    );
    update_user_meta($userId, 'derma_seen_posts', $seen);
}

/** @return string Thumbnail URL or empty string when unavailable. */
function dv_theme_vimeo_thumbnail(string $vimeoId): string
{
    if (preg_match('/^\d+$/', $vimeoId) !== 1) {
        return '';
    }
    $cacheKey = 'dv_vimeo_thumb_' . $vimeoId;
    $cached = get_transient($cacheKey);
    if (is_string($cached)) {
        return $cached;
    }
    $endpoint = add_query_arg(
        ['url' => 'https://vimeo.com/' . $vimeoId, 'width' => 1280],
        'https://vimeo.com/api/oembed.json',
    );
    $response = wp_remote_get($endpoint, [
        'timeout' => 5,
        'redirection' => 2,
        'headers' => ['Accept' => 'application/json'],
    ]);
    if (is_wp_error($response) || (int) wp_remote_retrieve_response_code($response) !== 200) {
        set_transient($cacheKey, '', HOUR_IN_SECONDS);
        return '';
    }
    $body = json_decode((string) wp_remote_retrieve_body($response), true);
    $url = is_array($body) ? (string) ($body['thumbnail_url'] ?? '') : '';
    if ($url === '' || ! wp_http_validate_url($url)) {
        set_transient($cacheKey, '', HOUR_IN_SECONDS);
        return '';
    }
    $parts = wp_parse_url($url);
    if (! is_array($parts) || strtolower((string) ($parts['scheme'] ?? '')) !== 'https') {
        set_transient($cacheKey, '', HOUR_IN_SECONDS);
        return '';
    }
    set_transient($cacheKey, $url, DAY_IN_SECONDS);
    return $url;
}

function dv_theme_icon(string $name = 'arrow', string $class = ''): void
{
    $paths = [
        'home' => '<path opacity=".5" d="M2 12.204c0-2.289 0-3.433.519-4.381.519-.949 1.468-1.537 3.365-2.715l2-1.241C9.889 2.622 10.892 2 12 2s2.111.622 4.116 1.867l2 1.241c1.897 1.178 2.846 1.766 3.365 2.715.519.948.519 2.092.519 4.381v1.521c0 3.901 0 5.851-1.172 7.063C19.657 22 17.771 22 14 22h-4c-3.771 0-5.657 0-6.828-1.212C2 19.576 2 17.626 2 13.725v-1.521Z" fill="currentColor"/><path d="M11.25 18a.75.75 0 0 0 1.5 0v-3a.75.75 0 0 0-1.5 0v3Z" fill="currentColor"/>',
        'user' => '<path opacity=".5" d="M22 12c0 5.523-4.477 10-10 10S2 17.523 2 12 6.477 2 12 2s10 4.477 10 10Z" fill="currentColor"/><path d="M16.807 19.011A8.46 8.46 0 0 1 12 20.5a8.46 8.46 0 0 1-4.807-1.489c-.604-.415-.862-1.205-.511-1.848C7.41 15.83 8.91 15 12 15s4.59.83 5.318 2.163c.351.643.093 1.433-.511 1.848ZM12 12a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z" fill="currentColor"/>',
        'login' => '<path opacity=".5" d="M16 2h-1c-2.829 0-4.242 0-5.121.879C9 3.758 9 5.172 9 8v8c0 2.829 0 4.243.879 5.122C10.757 22 12.171 22 14.998 22H16c2.828 0 4.242 0 5.121-.879C22 20.243 22 18.828 22 16V8c0-2.829 0-4.243-.879-5.121C20.242 2 18.828 2 16 2Z" fill="currentColor"/><path fill-rule="evenodd" clip-rule="evenodd" d="M1.251 11.999a.75.75 0 0 1 .75-.75h11.972l-1.96-1.681a.75.75 0 1 1 .976-1.138l3.5 3a.75.75 0 0 1 0 1.139l-3.5 3a.75.75 0 0 1-.976-1.139l1.96-1.681H2.001a.75.75 0 0 1-.75-.75Z" fill="currentColor"/>',
        'logout' => '<path opacity=".5" d="M16 2h-1c-2.829 0-4.242 0-5.121.879C9 3.758 9 5.172 9 8v8c0 2.829 0 4.243.879 5.122C10.757 22 12.171 22 14.998 22H16c2.828 0 4.242 0 5.121-.879C22 20.243 22 18.828 22 16V8c0-2.829 0-4.243-.879-5.121C20.242 2 18.828 2 16 2Z" fill="currentColor"/><path fill-rule="evenodd" clip-rule="evenodd" d="M15.75 12a.75.75 0 0 0-.75-.75H4.027l1.961-1.681a.75.75 0 1 0-.976-1.138l-3.5 3a.75.75 0 0 0 0 1.139l3.5 3a.75.75 0 1 0 .976-1.139l-1.961-1.681H15a.75.75 0 0 0 .75-.75Z" fill="currentColor"/>',
        'arrow' => '<path fill="currentColor" d="M4 11.25a.75.75 0 0 0 0 1.5h9.25V18a.75.75 0 0 0 1.28.53l6-6a.75.75 0 0 0 0-1.06l-6-6A.75.75 0 0 0 13.25 6v5.25H4Z"/>',
        'search' => '<path fill="currentColor" d="M20.313 11.157a9.157 9.157 0 1 1-18.313 0 9.157 9.157 0 0 1 18.313 0" opacity=".5"/><path fill="currentColor" d="m17.1 18.122 3.666 3.666a.723.723 0 0 0 1.023-1.022L18.122 17.1a9 9 0 0 1-1.022 1.022"/>',
        'play' => '<path fill="currentColor" d="M21.409 9.353c2.121 1.153 2.121 4.14 0 5.294L8.597 21.615C6.534 22.736 4 21.276 4 18.967V5.033c0-2.31 2.534-3.769 4.597-2.648l12.812 6.968Z"/>',
        'file' => '<g fill="currentColor"><path d="M3 10c0-3.771 0-5.657 1.172-6.828C5.343 2 7.229 2 11 2h2c3.771 0 5.657 0 6.828 1.172C21 4.343 21 6.229 21 10v4c0 3.771 0 5.657-1.172 6.828C18.657 22 16.771 22 13 22h-2c-3.771 0-5.657 0-6.828-1.172C3 19.657 3 17.771 3 14v-4Z" opacity=".5"/><path fill-rule="evenodd" d="M7.25 8A.75.75 0 0 1 8 7.25h8a.75.75 0 0 1 0 1.5H8A.75.75 0 0 1 7.25 8Zm0 4a.75.75 0 0 1 .75-.75h8a.75.75 0 0 1 0 1.5H8a.75.75 0 0 1-.75-.75Zm0 4a.75.75 0 0 1 .75-.75h5a.75.75 0 0 1 0 1.5H8a.75.75 0 0 1-.75-.75Z" clip-rule="evenodd"/></g>',
        'file-pdf' => '<g fill="currentColor"><path d="M4 4.5A2.5 2.5 0 0 1 6.5 2H13l5 5v12.5A2.5 2.5 0 0 1 15.5 22h-9A2.5 2.5 0 0 1 4 19.5v-15Z" opacity=".45"/><path d="M13 2v4.5A1.5 1.5 0 0 0 14.5 8H19L13 2Z"/><path d="M7.2 12.1h1.55c.95 0 1.55.52 1.55 1.32 0 .82-.6 1.33-1.55 1.33H8.05v1.75H7.2v-4.4Zm.85.72v1.42h.6c.42 0 .7-.2.7-.71s-.28-.71-.7-.71h-.6Zm3.35-.72h1.82c1.18 0 1.95.72 1.95 1.84s-.77 1.84-1.95 1.84h-.97v1.72h-.85v-5.4Zm.85.72v2.52h.92c.7 0 1.12-.4 1.12-1.26s-.42-1.26-1.12-1.26h-.92Zm3.55 3.96.38-.64c.3.2.72.36 1.16.36.42 0 .62-.14.62-.38 0-.22-.16-.34-.7-.5l-.48-.14c-.86-.24-1.26-.66-1.26-1.28 0-.78.66-1.34 1.7-1.34.52 0 1 .14 1.34.38l-.34.66a1.7 1.7 0 0 0-1.02-.3c-.4 0-.62.16-.62.4 0 .22.16.34.7.5l.48.14c.94.28 1.28.7 1.28 1.3 0 .84-.66 1.4-1.8 1.4-.6 0-1.18-.16-1.54-.46Z"/></g>',
        'file-image' => '<g fill="currentColor"><path d="M4 4.5A2.5 2.5 0 0 1 6.5 2H13l5 5v12.5A2.5 2.5 0 0 1 15.5 22h-9A2.5 2.5 0 0 1 4 19.5v-15Z" opacity=".45"/><path d="M13 2v4.5A1.5 1.5 0 0 0 14.5 8H19L13 2Z"/><path d="M8.25 11.25a1.25 1.25 0 1 1 2.5 0 1.25 1.25 0 0 1-2.5 0Zm-.4 6.5 2.1-2.7a.75.75 0 0 1 1.16-.05l1.12 1.2 1.7-2.2a.75.75 0 0 1 1.2.02l1.72 2.35a.75.75 0 0 1-.6 1.2H7.45a.75.75 0 0 1-.6-1.22Z"/></g>',
        'menu' => '<g fill="currentColor"><path d="M12 22c-4.714 0-7.071 0-8.536-1.464C2 19.07 2 16.714 2 12s0-7.071 1.464-8.536C4.93 2 7.286 2 12 2s7.071 0 8.536 1.464C22 4.93 22 7.286 22 12s0 7.071-1.464 8.536C19.07 22 16.714 22 12 22Z" opacity=".35"/><path d="M18 8.75H6a.75.75 0 0 1 0-1.5h12a.75.75 0 0 1 0 1.5Zm0 4H6a.75.75 0 0 1 0-1.5h12a.75.75 0 0 1 0 1.5Zm0 4H6a.75.75 0 0 1 0-1.5h12a.75.75 0 0 1 0 1.5Z"/></g>',
        'check' => '<g fill="currentColor"><path d="M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0Z" opacity=".5"/><path d="M16.03 8.97a.75.75 0 0 1 0 1.06l-5 5a.75.75 0 0 1-1.06 0l-2-2a.75.75 0 0 1 1.06-1.06l1.47 1.47 4.47-4.47a.75.75 0 0 1 1.06 0Z"/></g>',
        'lock' => '<g fill="currentColor"><path d="M2 16c0-2.828 0-4.243.879-5.121C3.757 10 5.172 10 8 10h8c2.828 0 4.243 0 5.121.879C22 11.757 22 13.172 22 16s0 4.243-.879 5.121C20.243 22 18.828 22 16 22H8c-2.828 0-4.243 0-5.121-.879C2 20.243 2 18.828 2 16Z" opacity=".5"/><path d="M12 18a2 2 0 1 0 0-4 2 2 0 0 0 0 4ZM6.75 8a5.25 5.25 0 0 1 10.5 0v2.004c.567.005 1.064.018 1.5.051V8a6.75 6.75 0 0 0-13.5 0v2.055c.437-.033.933-.046 1.5-.051V8Z"/></g>',
        'video' => '<g fill="currentColor"><path fill-rule="evenodd" d="M15.328 7.542H8.672c-3.374 0-5.062 0-6.01.987-.948.987-.725 2.511-.278 5.56l.422 2.892c.35 2.391.525 3.587 1.422 4.303C5.126 22 6.449 22 9.095 22h5.81c2.646 0 3.97 0 4.867-.716.897-.716 1.072-1.912 1.422-4.303l.422-2.892c.447-3.049.67-4.573-.278-5.56-.948-.987-2.636-.987-6.01-.987Zm-.747 8.252c.559-.346.559-1.242 0-1.588l-3.371-2.09c-.543-.337-1.21.101-1.21.794v4.18c0 .693.667 1.131 1.21.794l3.371-2.09Z" clip-rule="evenodd"/><path d="M8.51 2h6.98c.232 0 .41 0 .566.015 1.108.109 2.015.775 2.4 1.672H5.544c.384-.897 1.291-1.563 2.399-1.672C8.099 2 8.277 2 8.51 2Z" opacity=".5"/></g>',
        'calendar' => '<g fill="currentColor"><path d="M6.94 2a.74.74 0 0 1 .753.724v1.461c.668-.013 1.417-.013 2.26-.013h4.015c.842 0 1.59 0 2.259.013V2.724a.74.74 0 0 1 .753-.724.74.74 0 0 1 .753.724v1.525c1.445.111 2.394.384 3.09 1.055.698.67.982 1.582 1.097 2.972L22 9H2v-.724c.116-1.39.4-2.302 1.097-2.972.697-.671 1.645-.944 3.09-1.055V2.724A.74.74 0 0 1 6.94 2Z"/><path d="M22 14v-2c0-.839-.004-2.335-.017-3H2.01C1.996 9.665 2 11.161 2 12v2c0 3.771 0 5.657 1.171 6.828C4.343 22 6.228 22 10 22h4c3.771 0 5.657 0 6.828-1.172C22 19.657 22 17.771 22 14Z" opacity=".5"/></g>',
        'bell' => '<g fill="currentColor"><path d="M18.749 9v.704c0 .845.241 1.671.693 2.374l1.108 1.723c1.011 1.574.239 3.713-1.52 4.211a25.36 25.36 0 0 1-14.06 0c-1.759-.498-2.531-2.637-1.52-4.211l1.108-1.723a4.39 4.39 0 0 0 .693-2.374V9C5.251 5.134 8.273 2 12 2s6.749 3.134 6.749 7Z" opacity=".5"/><path d="M7.243 18.545A5 5 0 0 0 12 22a5 5 0 0 0 4.757-3.455 25.76 25.76 0 0 1-9.514 0Z"/></g>',
        'user-add' => '<g fill="currentColor"><circle cx="12" cy="6" r="4"/><path d="M18.095 15.031C17.67 15 17.15 15 16.5 15c-1.65 0-2.475 0-2.987.513C13 16.025 13 16.85 13 18.5c0 1.166 0 1.92.181 2.443A12.3 12.3 0 0 1 12 21c-3.866 0-7-1.791-7-4s3.134-4 7-4c2.613 0 4.892.818 6.095 2.031Z" opacity=".5"/><path fill-rule="evenodd" d="M16.5 22c-1.65 0-2.475 0-2.987-.513C13 20.975 13 20.15 13 18.5s0-2.475.513-2.987C14.025 15 14.85 15 16.5 15s2.475 0 2.987.513C20 16.025 20 16.85 20 18.5s0 2.475-.513 2.987C18.975 22 18.15 22 16.5 22Zm.583-5.056a.583.583 0 1 0-1.166 0v.973h-.973a.583.583 0 1 0 0 1.166h.973v.973a.583.583 0 1 0 1.166 0v-.973h.973a.583.583 0 1 0 0-1.166h-.973v-.973Z" clip-rule="evenodd"/></g>',
        'shield-check' => '<g fill="currentColor"><path d="M3.378 5.082C3 5.62 3 7.22 3 10.417v1.574c0 5.638 4.239 8.375 6.899 9.536C10.62 21.842 10.98 22 12 22s1.38-.158 2.101-.473C16.761 20.366 21 17.629 21 11.991v-1.574c0-3.198 0-4.797-.378-5.335-.377-.537-1.88-1.052-4.887-2.081l-.573-.196C13.595 2.268 12.811 2 12 2s-1.595.268-3.162.805L8.265 3C5.258 4.03 3.755 4.545 3.378 5.082Z" opacity=".5"/><path d="M15.06 10.5a.75.75 0 0 0-1.12-1l-3.011 3.374-.87-.973a.75.75 0 1 0-1.118.999l1.428 1.6a.75.75 0 0 0 1.119 0l3.571-4Z"/></g>',
        'archive' => '<g fill="currentColor"><path fill-rule="evenodd" d="M11.5 21h1c3.771 0 5.657 0 6.828-1.172C20.5 18.657 20.5 16.771 20.5 13V6.998H3.5V13c0 3.771 0 5.657 1.172 6.828C5.843 21 7.729 21 11.5 21ZM9.076 11.117C9 11.301 9 11.534 9 12s0 .699.076.883c.102.245.296.44.541.541.184.076.417.076.883.076h3c.466 0 .699 0 .883-.076a1 1 0 0 0 .541-.541C15 12.699 15 12.466 15 12s0-.699-.076-.883a1 1 0 0 0-.541-.541c-.184-.076-.417-.076-.883-.076h-3c-.466 0-.699 0-.883.076a1 1 0 0 0-.541.541Z" clip-rule="evenodd"/><path d="M2 5c0-.943 0-1.414.293-1.707C2.586 3 3.057 3 4 3h16c.943 0 1.414 0 1.707.293C22 3.586 22 4.057 22 5s0 1.414-.293 1.707C21.414 7 20.943 7 20 7H4c-.943 0-1.414 0-1.707-.293C2 6.414 2 5.943 2 5Z" opacity=".5"/></g>',
        'download' => '<g fill="currentColor"><path d="M12 3a.75.75 0 0 1 .75.75v8.69l2.22-2.22a.75.75 0 1 1 1.06 1.06l-3.5 3.5a.75.75 0 0 1-1.06 0l-3.5-3.5a.75.75 0 1 1 1.06-1.06l2.22 2.22V3.75A.75.75 0 0 1 12 3Z"/><path d="M4.75 16.25a.75.75 0 0 1 .75.75v1.5c0 .414.336.75.75.75h11.5a.75.75 0 0 0 .75-.75V17a.75.75 0 0 1 1.5 0v1.5A2.25 2.25 0 0 1 17.75 20.75H6.25A2.25 2.25 0 0 1 4 18.5V17a.75.75 0 0 1 .75-.75Z" opacity=".6"/></g>',
        'list' => '<g fill="currentColor"><path d="M4 6.75A.75.75 0 0 1 4.75 6h14.5a.75.75 0 0 1 0 1.5H4.75A.75.75 0 0 1 4 6.75Zm0 5.25a.75.75 0 0 1 .75-.75h14.5a.75.75 0 0 1 0 1.5H4.75A.75.75 0 0 1 4 12Zm0 5.25a.75.75 0 0 1 .75-.75h14.5a.75.75 0 0 1 0 1.5H4.75a.75.75 0 0 1-.75-.75Z"/></g>',
        'chevron-left' => '<path fill="currentColor" fill-rule="evenodd" d="M15.53 4.47a.75.75 0 0 1 0 1.06L9.06 12l6.47 6.47a.75.75 0 1 1-1.06 1.06l-7-7a.75.75 0 0 1 0-1.06l7-7a.75.75 0 0 1 1.06 0Z" clip-rule="evenodd"/>',
        'chevron-right' => '<path fill="currentColor" fill-rule="evenodd" d="M8.47 4.47a.75.75 0 0 1 1.06 0l7 7a.75.75 0 0 1 0 1.06l-7 7a.75.75 0 0 1-1.06-1.06L14.94 12 8.47 5.53a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd"/>',
        'close' => '<path fill="currentColor" fill-rule="evenodd" d="M6.22 4.97a.75.75 0 0 0-1.06 1.06L10.94 12l-5.78 5.97a.75.75 0 1 0 1.06 1.06L12 13.06l5.72 5.97a.75.75 0 1 0 1.06-1.06L13.06 12l5.78-5.97a.75.75 0 0 0-1.06-1.06L12 10.94 6.22 4.97Z" clip-rule="evenodd"/>',
        'external' => '<g fill="currentColor"><path fill-rule="evenodd" d="M14.25 4.75a.75.75 0 0 1 .75-.75h5a.75.75 0 0 1 .75.75v5a.75.75 0 0 1-1.5 0V6.56l-6.22 6.22a.75.75 0 1 1-1.06-1.06l6.22-6.22H15a.75.75 0 0 1-.75-.75Z" clip-rule="evenodd"/><path d="M5 5.5A2.5 2.5 0 0 0 2.5 8v10.5A2.5 2.5 0 0 0 5 21h10.5a2.5 2.5 0 0 0 2.5-2.5V14a.75.75 0 0 0-1.5 0v4.5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V8a1 1 0 0 1 1-1h4.5a.75.75 0 0 0 0-1.5H5Z" opacity=".6"/></g>',
    ];
    echo '<svg class="icon icon-' . esc_attr($name) . ' ' . esc_attr($class) . '" width="24" height="24" viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . ($paths[$name] ?? $paths['arrow']) . '</svg>';
}

function dv_theme_material_info(int $postId): array
{
    $mime = strtolower((string) get_post_meta($postId, 'derma_mime_type', true));
    $savedName = (string) get_post_meta($postId, 'derma_file_name', true);
    $extFromName = strtolower((string) pathinfo($savedName, PATHINFO_EXTENSION));
    if ($extFromName === 'jpeg') {
        $extFromName = 'jpg';
    }

    $extFromMime = '';
    if ($mime === 'application/pdf') {
        $extFromMime = 'pdf';
    } elseif ($mime === 'image/png') {
        $extFromMime = 'png';
    } elseif ($mime === 'image/jpeg') {
        $extFromMime = 'jpg';
    } elseif ($mime === 'image/webp') {
        $extFromMime = 'webp';
    }

    $ext = $extFromMime !== '' ? $extFromMime : ($extFromName !== '' ? $extFromName : 'pdf');
    $isImage = str_starts_with($mime, 'image/') || in_array($ext, ['png', 'jpg', 'webp'], true);
    if ($isImage && ! in_array($ext, ['png', 'jpg', 'webp'], true)) {
        $ext = 'png';
    }
    if (! $isImage) {
        $ext = 'pdf';
    }

    $formatNames = [
        'pdf' => 'PDF 문서',
        'png' => 'PNG 이미지',
        'jpg' => 'JPG 이미지',
        'webp' => 'WebP 이미지',
    ];
    $formatName = $formatNames[$ext] ?? ($isImage ? '이미지' : '문서');
    $icon = $isImage ? 'file-image' : 'file-pdf';

    if ($savedName === '') {
        $post = get_post($postId);
        $slug = $post ? $post->post_name : 'document';
        $savedName = $slug . '.' . $ext;
    }

    $savedSize = (string) get_post_meta($postId, 'derma_file_size', true);
    if ($savedSize === '') {
        $savedSize = $isImage ? '9.4 KB' : '55 KB';
    }

    $downloadAllowed = get_post_meta($postId, 'derma_download_allowed', true) !== '0';

    return [
        'filename' => $savedName,
        'filesize' => $savedSize,
        'format' => $formatName,
        'ext' => strtoupper($ext),
        'icon' => $icon,
        'is_image' => $isImage,
        'download_allowed' => $downloadAllowed,
    ];
}
function dv_theme_tax_select(string $taxonomy, string $name, string $label): void
{
    $terms = get_terms(['taxonomy' => $taxonomy, 'hide_empty' => true]);
    echo '<label class="filter-select">' . esc_html($label) . '<select name="' . esc_attr($name) . '"><option value="">전체</option>';
    if (!is_wp_error($terms)) {
        foreach ($terms as $term) { echo '<option value="' . esc_attr($term->slug) . '" ' . selected(dv_theme_input($name), $term->slug, false) . '>' . esc_html($term->name) . '</option>'; }
    }
    echo '</select></label>';
}

/**
 * @param array{id?:string,name?:string,action?:string,type?:string,label?:string,placeholder?:string,value?:string,compact?:bool,submit?:bool,as_form?:bool} $args
 */
function dv_theme_search_field(array $args = []): void
{
    $id = (string) ($args['id'] ?? 'archive-search');
    $name = (string) ($args['name'] ?? 'q');
    $action = (string) ($args['action'] ?? home_url('/videos/'));
    $type = (string) ($args['type'] ?? '');
    $label = (string) ($args['label'] ?? '검색');
    $placeholder = (string) ($args['placeholder'] ?? '무엇을 찾고 계신가요?');
    $value = (string) ($args['value'] ?? '');
    $compact = ! empty($args['compact']);
    $asForm = ! array_key_exists('as_form', $args) || (bool) $args['as_form'];
    $submit = array_key_exists('submit', $args) ? (bool) $args['submit'] : ($asForm && ! $compact);
    $listId = $id . '-suggest';
    $class = 'search-field' . ($compact ? ' search-field-compact header-search' : '');
    $attrs = ' class="' . esc_attr($class) . '" data-search-suggest data-suggest-type="' . esc_attr($type) . '"';
    if ($asForm) {
        echo '<form role="search" method="get" action="' . esc_url($action) . '"' . $attrs . '>';
    } else {
        echo '<div' . $attrs . '>';
    }
    dv_theme_icon('search');
    echo '<div class="search-suggest-wrap">';
    echo '<label class="screen-reader-text" for="' . esc_attr($id) . '">' . esc_html($label) . '</label>';
    echo '<input id="' . esc_attr($id) . '" type="search" name="' . esc_attr($name) . '" value="' . esc_attr($value) . '" placeholder="' . esc_attr($placeholder) . '" autocomplete="off" aria-autocomplete="list" aria-controls="' . esc_attr($listId) . '" aria-expanded="false">';
    echo '<ul id="' . esc_attr($listId) . '" class="search-suggest" role="listbox" hidden></ul>';
    echo '</div>';
    if ($submit) {
        echo '<button type="submit" class="button button-dark">검색</button>';
    } elseif ($asForm) {
        echo '<button type="submit" class="search-submit-icon" aria-label="검색">';
        dv_theme_icon('search');
        echo '</button>';
    }
    echo $asForm ? '</form>' : '</div>';
}

/**
 * Retrieves seminar schedule data formatted for calendar and agenda display.
 *
 * @param string|null $yearMonth Format YYYY-MM. Defaults to current month in Asia/Seoul.
 * @return array<string, mixed>
 */
function dv_theme_get_seminar_calendar_data(?string $yearMonth = null): array
{
    $now = current_time('timestamp');
    $currentMonthStr = wp_date('Y-m', $now);
    $todayStr = wp_date('Y-m-d', $now);

    if (!is_string($yearMonth) || preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $yearMonth) !== 1) {
        $yearMonth = $currentMonthStr;
    }

    $year = (int) substr($yearMonth, 0, 4);
    $month = (int) substr($yearMonth, 5, 2);

    $firstDayTs = strtotime(sprintf('%04d-%02d-01 00:00:00', $year, $month));
    $daysInMonth = (int) date('t', $firstDayTs);
    $startDayOfWeek = (int) date('w', $firstDayTs); // 0 (Sun) .. 6 (Sat)

    $prevMonth = date('Y-m', strtotime('-1 month', $firstDayTs));
    $nextMonth = date('Y-m', strtotime('+1 month', $firstDayTs));

    $posts = get_posts([
        'post_type' => 'dv_seminar',
        'post_status' => 'publish',
        'posts_per_page' => -1,
        'orderby' => 'meta_value',
        'meta_key' => 'derma_seminar_starts_at',
        'order' => 'ASC',
    ]);

    $eventsByDate = [];
    $monthEvents = [];
    $myRegisteredMonthEventsCount = 0;

    $koreanDays = ['일', '월', '화', '수', '목', '금', '토'];

    foreach ($posts as $post) {
        $startMeta = (string) get_post_meta($post->ID, 'derma_seminar_starts_at', true);
        if ($startMeta === '') {
            continue;
        }
        $startTs = strtotime($startMeta);
        if ($startTs === false) {
            continue;
        }
        $dateKey = wp_date('Y-m-d', $startTs);
        $endMeta = (string) get_post_meta($post->ID, 'derma_seminar_ends_at', true);
        $endTs = $endMeta !== '' ? strtotime($endMeta) : false;
        $location = (string) get_post_meta($post->ID, 'derma_seminar_location', true);
        $regUrl = (string) get_post_meta($post->ID, 'derma_seminar_registration_url', true);

        $isPast = $endTs !== false ? $endTs < $now : $startTs < $now;
        $hasRsvp = !$isPast && $regUrl !== '' && wp_parse_url($regUrl, PHP_URL_SCHEME) === 'https';
        $dayOfWeekKorean = $koreanDays[(int) wp_date('w', $startTs)] ?? '';
        $isMyRegistered = is_user_logged_in() && dv_theme_is_seminar_registered($post->ID);

        $eventData = [
            'id' => $post->ID,
            'title' => get_the_title($post),
            'permalink' => get_permalink($post),
            'starts_at' => $startMeta,
            'ends_at' => $endMeta,
            'time' => wp_date('H:i', $startTs),
            'time_range' => wp_date('H:i', $startTs) . ($endTs ? ' ~ ' . wp_date('H:i', $endTs) : ''),
            'date_formatted' => wp_date('n월 j일', $startTs) . ' (' . $dayOfWeekKorean . ')',
            'location' => $location !== '' ? $location : '온라인 라이브',
            'registration_url' => $regUrl,
            'is_past' => $isPast,
            'has_rsvp' => $hasRsvp,
            'is_my_registered' => $isMyRegistered,
        ];

        if (!isset($eventsByDate[$dateKey])) {
            $eventsByDate[$dateKey] = [];
        }
        $eventsByDate[$dateKey][] = $eventData;

        if (substr($dateKey, 0, 7) === $yearMonth) {
            $monthEvents[] = $eventData;
            if ($isMyRegistered) {
                $myRegisteredMonthEventsCount++;
            }
        }
    }

    return [
        'year' => $year,
        'month' => $month,
        'year_month' => $yearMonth,
        'formatted_title' => $year . '년 ' . $month . '월',
        'prev_month' => $prevMonth,
        'next_month' => $nextMonth,
        'current_month' => $currentMonthStr,
        'is_current_month' => ($yearMonth === $currentMonthStr),
        'days_in_month' => $daysInMonth,
        'start_day_of_week' => $startDayOfWeek,
        'today' => $todayStr,
        'events_by_date' => $eventsByDate,
        'month_events' => $monthEvents,
        'total_month_events' => count($monthEvents),
        'my_registered_count' => $myRegisteredMonthEventsCount,
    ];
}
