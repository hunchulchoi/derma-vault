<?php
/** Theme presentation, guarded routes, and member sign-in. */
defined('ABSPATH') || exit;

function dv_theme_types(): array
{
    return [
        'dv_video' => ['videos', '영상 아카이브', '영상', '지난 강의의 핵심을, 나의 속도로.'],
        'dv_material' => ['materials', '자료 라이브러리', '자료', '필요한 제품 정보를 한곳에서 찾아보세요.'],
        'dv_seminar' => ['seminars', '세미나 일정', '세미나', '다음 배움의 자리를 확인하세요.'],
        'dv_notice' => ['notices', '공지사항', '공지', '새로운 소식과 이용 안내를 전합니다.'],
    ];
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
    wp_enqueue_style('dv-tokens', $uri . '/assets/css/tokens.css', [], '1.1.0');
    wp_enqueue_style('dv-app', $uri . '/assets/css/app.css', ['dv-tokens'], '1.4.0');
    wp_enqueue_script('dv-app', $uri . '/assets/js/app.js', [], '1.0.0', ['in_footer' => true, 'strategy' => 'defer']);
    wp_localize_script('dv-app', 'dermaVault', ['restUrl' => esc_url_raw(rest_url('derma-vault/v1/')), 'nonce' => wp_create_nonce('wp_rest')]);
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
function dv_theme_icon(string $name = 'arrow', string $class = ''): void
{
    $paths = [
        'arrow' => '<path fill="currentColor" d="M4 11.25a.75.75 0 0 0 0 1.5h9.25V18a.75.75 0 0 0 1.28.53l6-6a.75.75 0 0 0 0-1.06l-6-6A.75.75 0 0 0 13.25 6v5.25H4Z"/>',
        'search' => '<path fill="currentColor" d="M20.313 11.157a9.157 9.157 0 1 1-18.313 0 9.157 9.157 0 0 1 18.313 0" opacity=".5"/><path fill="currentColor" d="m17.1 18.122 3.666 3.666a.723.723 0 0 0 1.023-1.022L18.122 17.1a9 9 0 0 1-1.022 1.022"/>',
        'play' => '<path fill="currentColor" d="M21.409 9.353c2.121 1.153 2.121 4.14 0 5.294L8.597 21.615C6.534 22.736 4 21.276 4 18.967V5.033c0-2.31 2.534-3.769 4.597-2.648l12.812 6.968Z"/>',
        'file' => '<g fill="currentColor"><path d="M3 10c0-3.771 0-5.657 1.172-6.828C5.343 2 7.229 2 11 2h2c3.771 0 5.657 0 6.828 1.172C21 4.343 21 6.229 21 10v4c0 3.771 0 5.657-1.172 6.828C18.657 22 16.771 22 13 22h-2c-3.771 0-5.657 0-6.828-1.172C3 19.657 3 17.771 3 14v-4Z" opacity=".5"/><path fill-rule="evenodd" d="M7.25 8A.75.75 0 0 1 8 7.25h8a.75.75 0 0 1 0 1.5H8A.75.75 0 0 1 7.25 8Zm0 4a.75.75 0 0 1 .75-.75h8a.75.75 0 0 1 0 1.5H8a.75.75 0 0 1-.75-.75Zm0 4a.75.75 0 0 1 .75-.75h5a.75.75 0 0 1 0 1.5H8a.75.75 0 0 1-.75-.75Z" clip-rule="evenodd"/></g>',
        'menu' => '<g fill="currentColor"><path d="M12 22c-4.714 0-7.071 0-8.536-1.464C2 19.07 2 16.714 2 12s0-7.071 1.464-8.536C4.93 2 7.286 2 12 2s7.071 0 8.536 1.464C22 4.93 22 7.286 22 12s0 7.071-1.464 8.536C19.07 22 16.714 22 12 22Z" opacity=".35"/><path d="M18 8.75H6a.75.75 0 0 1 0-1.5h12a.75.75 0 0 1 0 1.5Zm0 4H6a.75.75 0 0 1 0-1.5h12a.75.75 0 0 1 0 1.5Zm0 4H6a.75.75 0 0 1 0-1.5h12a.75.75 0 0 1 0 1.5Z"/></g>',
        'check' => '<g fill="currentColor"><path d="M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0Z" opacity=".5"/><path d="M16.03 8.97a.75.75 0 0 1 0 1.06l-5 5a.75.75 0 0 1-1.06 0l-2-2a.75.75 0 0 1 1.06-1.06l1.47 1.47 4.47-4.47a.75.75 0 0 1 1.06 0Z"/></g>',
        'lock' => '<g fill="currentColor"><path d="M2 16c0-2.828 0-4.243.879-5.121C3.757 10 5.172 10 8 10h8c2.828 0 4.243 0 5.121.879C22 11.757 22 13.172 22 16s0 4.243-.879 5.121C20.243 22 18.828 22 16 22H8c-2.828 0-4.243 0-5.121-.879C2 20.243 2 18.828 2 16Z" opacity=".5"/><path d="M12 18a2 2 0 1 0 0-4 2 2 0 0 0 0 4ZM6.75 8a5.25 5.25 0 0 1 10.5 0v2.004c.567.005 1.064.018 1.5.051V8a6.75 6.75 0 0 0-13.5 0v2.055c.437-.033.933-.046 1.5-.051V8Z"/></g>',
        'video' => '<g fill="currentColor"><path fill-rule="evenodd" d="M15.328 7.542H8.672c-3.374 0-5.062 0-6.01.987-.948.987-.725 2.511-.278 5.56l.422 2.892c.35 2.391.525 3.587 1.422 4.303C5.126 22 6.449 22 9.095 22h5.81c2.646 0 3.97 0 4.867-.716.897-.716 1.072-1.912 1.422-4.303l.422-2.892c.447-3.049.67-4.573-.278-5.56-.948-.987-2.636-.987-6.01-.987Zm-.747 8.252c.559-.346.559-1.242 0-1.588l-3.371-2.09c-.543-.337-1.21.101-1.21.794v4.18c0 .693.667 1.131 1.21.794l3.371-2.09Z" clip-rule="evenodd"/><path d="M8.51 2h6.98c.232 0 .41 0 .566.015 1.108.109 2.015.775 2.4 1.672H5.544c.384-.897 1.291-1.563 2.399-1.672C8.099 2 8.277 2 8.51 2Z" opacity=".5"/></g>',
        'calendar' => '<g fill="currentColor"><path d="M6.94 2a.74.74 0 0 1 .753.724v1.461c.668-.013 1.417-.013 2.26-.013h4.015c.842 0 1.59 0 2.259.013V2.724a.74.74 0 0 1 .753-.724.74.74 0 0 1 .753.724v1.525c1.445.111 2.394.384 3.09 1.055.698.67.982 1.582 1.097 2.972L22 9H2v-.724c.116-1.39.4-2.302 1.097-2.972.697-.671 1.645-.944 3.09-1.055V2.724A.74.74 0 0 1 6.94 2Z"/><path d="M22 14v-2c0-.839-.004-2.335-.017-3H2.01C1.996 9.665 2 11.161 2 12v2c0 3.771 0 5.657 1.171 6.828C4.343 22 6.228 22 10 22h4c3.771 0 5.657 0 6.828-1.172C22 19.657 22 17.771 22 14Z" opacity=".5"/></g>',
        'bell' => '<g fill="currentColor"><path d="M18.749 9v.704c0 .845.241 1.671.693 2.374l1.108 1.723c1.011 1.574.239 3.713-1.52 4.211a25.36 25.36 0 0 1-14.06 0c-1.759-.498-2.531-2.637-1.52-4.211l1.108-1.723a4.39 4.39 0 0 0 .693-2.374V9C5.251 5.134 8.273 2 12 2s6.749 3.134 6.749 7Z" opacity=".5"/><path d="M7.243 18.545A5 5 0 0 0 12 22a5 5 0 0 0 4.757-3.455 25.76 25.76 0 0 1-9.514 0Z"/></g>',
        'user-add' => '<g fill="currentColor"><circle cx="12" cy="6" r="4"/><path d="M18.095 15.031C17.67 15 17.15 15 16.5 15c-1.65 0-2.475 0-2.987.513C13 16.025 13 16.85 13 18.5c0 1.166 0 1.92.181 2.443A12.3 12.3 0 0 1 12 21c-3.866 0-7-1.791-7-4s3.134-4 7-4c2.613 0 4.892.818 6.095 2.031Z" opacity=".5"/><path fill-rule="evenodd" d="M16.5 22c-1.65 0-2.475 0-2.987-.513C13 20.975 13 20.15 13 18.5s0-2.475.513-2.987C14.025 15 14.85 15 16.5 15s2.475 0 2.987.513C20 16.025 20 16.85 20 18.5s0 2.475-.513 2.987C18.975 22 18.15 22 16.5 22Zm.583-5.056a.583.583 0 1 0-1.166 0v.973h-.973a.583.583 0 1 0 0 1.166h.973v.973a.583.583 0 1 0 1.166 0v-.973h.973a.583.583 0 1 0 0-1.166h-.973v-.973Z" clip-rule="evenodd"/></g>',
        'shield-check' => '<g fill="currentColor"><path d="M3.378 5.082C3 5.62 3 7.22 3 10.417v1.574c0 5.638 4.239 8.375 6.899 9.536C10.62 21.842 10.98 22 12 22s1.38-.158 2.101-.473C16.761 20.366 21 17.629 21 11.991v-1.574c0-3.198 0-4.797-.378-5.335-.377-.537-1.88-1.052-4.887-2.081l-.573-.196C13.595 2.268 12.811 2 12 2s-1.595.268-3.162.805L8.265 3C5.258 4.03 3.755 4.545 3.378 5.082Z" opacity=".5"/><path d="M15.06 10.5a.75.75 0 0 0-1.12-1l-3.011 3.374-.87-.973a.75.75 0 1 0-1.118.999l1.428 1.6a.75.75 0 0 0 1.119 0l3.571-4Z"/></g>',
        'archive' => '<g fill="currentColor"><path fill-rule="evenodd" d="M11.5 21h1c3.771 0 5.657 0 6.828-1.172C20.5 18.657 20.5 16.771 20.5 13V6.998H3.5V13c0 3.771 0 5.657 1.172 6.828C5.843 21 7.729 21 11.5 21ZM9.076 11.117C9 11.301 9 11.534 9 12s0 .699.076.883c.102.245.296.44.541.541.184.076.417.076.883.076h3c.466 0 .699 0 .883-.076a1 1 0 0 0 .541-.541C15 12.699 15 12.466 15 12s0-.699-.076-.883a1 1 0 0 0-.541-.541c-.184-.076-.417-.076-.883-.076h-3c-.466 0-.699 0-.883.076a1 1 0 0 0-.541.541Z" clip-rule="evenodd"/><path d="M2 5c0-.943 0-1.414.293-1.707C2.586 3 3.057 3 4 3h16c.943 0 1.414 0 1.707.293C22 3.586 22 4.057 22 5s0 1.414-.293 1.707C21.414 7 20.943 7 20 7H4c-.943 0-1.414 0-1.707-.293C2 6.414 2 5.943 2 5Z" opacity=".5"/></g>',
    ];
    echo '<svg class="icon icon-' . esc_attr($name) . ' ' . esc_attr($class) . '" width="24" height="24" viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . ($paths[$name] ?? $paths['arrow']) . '</svg>';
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
