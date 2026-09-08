<?php

declare(strict_types=1);

namespace DermaVault\Admin;

use DermaVault\Content\ContentTypes;

/** Top-level operations hub under wp-admin for non-developer staff. */
final class AdminDashboardPage
{
    public const MENU_SLUG = 'derma-vault';

    public function register(): void
    {
        add_action('admin_menu', [$this, 'registerMenu'], 9);
        add_action('admin_enqueue_scripts', [$this, 'enqueueAssets']);
    }

    public function registerMenu(): void
    {
        add_menu_page(
            'Derma Vault 운영',
            'Derma Vault',
            'manage_options',
            self::MENU_SLUG,
            [$this, 'render'],
            'dashicons-archive',
            3,
        );

        add_submenu_page(
            self::MENU_SLUG,
            '운영 홈',
            '운영 홈',
            'manage_options',
            self::MENU_SLUG,
            [$this, 'render'],
        );
    }

    public function enqueueAssets(string $hook): void
    {
        if (! str_contains($hook, self::MENU_SLUG) && ! str_contains($hook, 'derma-vault-')) {
            return;
        }

        $css = '.dv-ops{max-width:1100px}'
            . '.dv-ops-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));'
            . 'gap:14px;margin:18px 0 28px}'
            . '.dv-ops-card{background:#fff;border:1px solid #d7dbd4;border-radius:6px;padding:16px 18px;'
            . 'text-decoration:none;color:#1d2327;display:block}'
            . '.dv-ops-card:hover{border-color:#175c50;box-shadow:0 0 0 1px #175c50}'
            . '.dv-ops-card strong{display:block;font-size:28px;line-height:1.2;color:#175c50;margin-bottom:4px}'
            . '.dv-ops-card span{font-size:13px;color:#646970}'
            . '.dv-ops-actions{display:flex;flex-wrap:wrap;gap:10px;margin:0 0 28px}'
            . '.dv-ops-actions a.button{min-height:36px}'
            . '.dv-ops-table{margin-top:8px}'
            . '.dv-ops-muted{color:#646970}';
        wp_register_style('derma-vault-ops', false, [], '1.0.0');
        wp_enqueue_style('derma-vault-ops');
        wp_add_inline_style('derma-vault-ops', $css);
    }

    public function render(): void
    {
        if (! current_user_can('manage_options')) {
            wp_die('운영 화면에 접근할 권한이 없습니다.');
        }

        $pending = $this->countMembersByStatus('pending');
        $approved = $this->countMembersByStatus('approved');
        $counts = [];
        foreach (ContentTypes::PROTECTED_TYPES as $type) {
            $counts[$type] = (int) (wp_count_posts($type)->publish ?? 0);
        }

        $labels = [
            'dv_video' => '공개 영상',
            'dv_material' => '공개 자료',
            'dv_seminar' => '공개 세미나',
            'dv_notice' => '공개 공지',
        ];

        echo '<div class="wrap dv-ops"><h1>Derma Vault 운영 홈</h1>';
        echo '<p class="dv-ops-muted">회원 승인, 콘텐츠 등록, 감사 로그를 한곳에서 시작합니다. '
            . '비개발자 담당자용 허브입니다.</p>';

        echo '<div class="dv-ops-grid">';
        echo $this->statCard(
            (string) $pending,
            '승인 대기 회원',
            admin_url('admin.php?page=derma-vault-members'),
        );
        echo $this->statCard(
            (string) $approved,
            '승인 회원',
            admin_url('admin.php?page=derma-vault-members'),
        );
        foreach ($labels as $type => $label) {
            echo $this->statCard(
                (string) ($counts[$type] ?? 0),
                $label,
                admin_url('edit.php?post_type=' . $type),
            );
        }
        echo '</div>';

        echo '<h2>바로 등록</h2><div class="dv-ops-actions">';
        $actionMap = [
            'dv_video' => '영상 등록',
            'dv_material' => '자료 등록',
            'dv_seminar' => '세미나 등록',
            'dv_notice' => '공지 등록',
        ];
        foreach ($actionMap as $type => $label) {
            echo '<a class="button button-primary" href="'
                . esc_url(admin_url('post-new.php?post_type=' . $type))
                . '">' . esc_html($label) . '</a>';
        }
        echo '<a class="button" href="' . esc_url(admin_url('admin.php?page=derma-vault-members'))
            . '">회원 승인</a>';
        echo '<a class="button" href="' . esc_url(admin_url('admin.php?page=derma-vault-audit'))
            . '">감사 로그</a>';
        echo '</div>';

        echo '<h2>승인 대기 회원</h2>';
        echo $this->renderPendingTable();
        echo '</div>';
    }

    private function statCard(string $value, string $label, string $url): string
    {
        return '<a class="dv-ops-card" href="' . esc_url($url) . '"><strong>'
            . esc_html($value) . '</strong><span>' . esc_html($label) . '</span></a>';
    }

    private function countMembersByStatus(string $status): int
    {
        $query = new \WP_User_Query([
            'number' => 1,
            'count_total' => true,
            'fields' => 'ID',
            'meta_key' => 'derma_membership_status',
            'meta_value' => $status,
        ]);

        return (int) $query->get_total();
    }

    private function renderPendingTable(): string
    {
        $users = get_users([
            'number' => 8,
            'meta_key' => 'derma_membership_status',
            'meta_value' => 'pending',
            'orderby' => 'registered',
            'order' => 'DESC',
        ]);

        $html = '<table class="widefat striped dv-ops-table"><thead><tr>'
            . '<th>이름</th><th>이메일</th><th>병원</th><th>가입일</th><th></th>'
            . '</tr></thead><tbody>';

        if ($users === []) {
            return $html . '<tr><td colspan="5">승인 대기 회원이 없습니다.</td></tr></tbody></table>';
        }

        foreach ($users as $user) {
            $detail = admin_url('admin.php?page=derma-vault-members&member=' . (int) $user->ID);
            $html .= '<tr>';
            $html .= '<td>' . esc_html($user->display_name) . '</td>';
            $html .= '<td>' . esc_html($user->user_email) . '</td>';
            $html .= '<td>' . esc_html((string) get_user_meta($user->ID, 'derma_hospital', true)) . '</td>';
            $html .= '<td>' . esc_html((string) $user->user_registered) . '</td>';
            $html .= '<td><a class="button button-small" href="' . esc_url($detail) . '">검토</a></td>';
            $html .= '</tr>';
        }

        return $html . '</tbody></table>';
    }
}
