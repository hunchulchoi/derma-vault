<?php

declare(strict_types=1);

namespace DermaVault\Membership;

use DermaVault\Audit\AuditLogger;
use DermaVault\Storage\ObjectStorage;
use DermaVault\Storage\S3ObjectStorage;

final class AdminMemberPage
{
    private const MENU_SLUG = 'derma-vault-members';
    private const ACTION = 'derma-vault-member-action';
    private const EVIDENCE_URL_TTL_SECONDS = 120;

    public function __construct(
        private readonly RegistrationService $registrationService,
        private readonly ?ObjectStorage $evidenceStorage = null,
        private readonly AuditLogger $auditLogger = new AuditLogger(),
    ) {
    }

    public function approve(int $userId, string $nonce): void
    {
        $this->authorize($nonce);
        $this->registrationService->approve($userId, get_current_user_id());
    }

    public function register(): void
    {
        add_action('admin_menu', [$this, 'registerMenu']);
        add_action('admin_post_derma_vault_member_review', [$this, 'handlePost']);
        add_action('admin_post_derma_vault_view_evidence', [$this, 'handleEvidenceView']);
    }

    public function registerMenu(): void
    {
        add_menu_page(
            'Derma Vault Members',
            'Derma Vault Members',
            'manage_options',
            self::MENU_SLUG,
            [$this, 'renderPage'],
            'dashicons-groups',
            58,
        );
    }

    public function renderPage(): void
    {
        $this->authorize('valid-render-nonce', false);
        $memberId = isset($_GET['member']) ? absint((string) $_GET['member']) : 0;

        echo '<div class="wrap"><h1>Derma Vault members</h1>';
        if ($memberId > 0) {
            $this->renderDetail($memberId);
        } else {
            $this->renderList();
        }
        echo '</div>';
    }

    public function handlePost(): never
    {
        $nonce = isset($_POST['_wpnonce']) ? (string) $_POST['_wpnonce'] : '';
        $this->authorize($nonce);
        $memberId = isset($_POST['member_id']) ? absint((string) $_POST['member_id']) : 0;
        $action = isset($_POST['review_action']) ? sanitize_key((string) $_POST['review_action']) : '';

        try {
            if ($memberId < 1) {
                throw new \InvalidArgumentException('A member is required.');
            }

            if ($action === 'approve') {
                $this->registrationService->approve($memberId, get_current_user_id());
            } elseif ($action === 'reject') {
                $this->registrationService->reject(
                    $memberId,
                    get_current_user_id(),
                    isset($_POST['reason']) ? sanitize_textarea_field((string) $_POST['reason']) : '',
                );
            } else {
                throw new \InvalidArgumentException('Unknown member review action.');
            }

            wp_safe_redirect(admin_url('admin.php?page=' . self::MENU_SLUG . '&member=' . $memberId . '&updated=1'));
        } catch (\InvalidArgumentException) {
            wp_safe_redirect(admin_url('admin.php?page=' . self::MENU_SLUG . '&member=' . $memberId . '&error=review'));
        }

        exit;
    }

    public function handleEvidenceView(): never
    {
        $memberId = isset($_POST['member_id']) ? absint((string) $_POST['member_id']) : 0;
        $nonce = isset($_POST['_wpnonce']) ? (string) $_POST['_wpnonce'] : '';

        try {
            $url = $this->evidenceUrl($memberId, $nonce);
            S3ObjectStorage::assertTrustedRedirect($url);
        } catch (\Throwable) {
            wp_die('Unable to view registration evidence.');
        }

        nocache_headers();
        // Only the server-generated URL with the configured S3 origin reaches here.
        wp_redirect($url);
        exit;
    }

    public function evidenceUrl(int $memberId, string $nonce): string
    {
        $this->authorizeEvidenceView($memberId, $nonce);
        $objectKey = (string) get_user_meta($memberId, 'derma_evidence_object_key', true);
        if (! S3ObjectStorage::isEvidenceKey($objectKey)) {
            throw new \InvalidArgumentException('Registration evidence is unavailable.');
        }

        $this->auditLogger->logEvidenceAccess($memberId, get_current_user_id(), 'granted');

        return (string) ($this->evidenceStorage ?? S3ObjectStorage::fromEnvironment())->temporaryUrl(
            $objectKey,
            self::EVIDENCE_URL_TTL_SECONDS,
        );
    }

    public function reject(int $userId, string $reason, string $nonce): void
    {
        $this->authorize($nonce);
        $this->registrationService->reject($userId, get_current_user_id(), $reason);
    }

    private function renderList(): void
    {
        $members = get_users(['orderby' => 'registered', 'order' => 'DESC']);
        echo '<table class="widefat striped"><thead><tr><th>Name</th><th>Email</th><th>Status</th><th></th>'
            . '</tr></thead><tbody>';
        foreach ($members as $member) {
            $memberId = (int) $member->ID;
            $url = admin_url('admin.php?page=' . self::MENU_SLUG . '&member=' . $memberId);
            echo '<tr><td>' . esc_html((string) $member->display_name) . '</td><td>'
                . esc_html((string) $member->user_email) . '</td><td>'
                . esc_html((string) get_user_meta($memberId, 'derma_membership_status', true)) . '</td><td><a href="'
                . esc_url($url) . '">Review</a></td></tr>';
        }
        echo '</tbody></table>';
    }

    private function renderDetail(int $memberId): void
    {
        $member = get_userdata($memberId);
        if ($member === false) {
            echo '<p>Member not found.</p>';
            return;
        }

        $encryptedIdentifier = (string) get_user_meta($memberId, 'derma_identifier_ciphertext', true);
        try {
            $identifier = (new \DermaVault\Security\IdentifierCipher())->decrypt($encryptedIdentifier);
        } catch (\RuntimeException) {
            $identifier = '';
        }

        $listUrl = admin_url('admin.php?page=' . self::MENU_SLUG);
        echo '<p><a href="' . esc_url($listUrl) . '">&larr; All members</a></p>';
        echo '<h2>' . esc_html((string) $member->display_name) . '</h2><dl>';
        $this->detailRow('Hospital', (string) get_user_meta($memberId, 'derma_hospital', true));
        $this->detailRow('Email', (string) $member->user_email);
        $this->detailRow('Phone', (string) get_user_meta($memberId, 'derma_phone', true));
        $this->detailRow('Identifier type', (string) get_user_meta($memberId, 'derma_identifier_type', true));
        $this->detailRow('Identifier', self::maskIdentifier($identifier));
        $this->detailRow('Status', (string) get_user_meta($memberId, 'derma_membership_status', true));
        echo '</dl><form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
        echo '<input type="hidden" name="action" value="derma_vault_view_evidence">'
            . '<input type="hidden" name="member_id" value="' . esc_attr((string) $memberId) . '">';
        wp_nonce_field($this->evidenceNonceAction($memberId));
        echo '<p><button class="button" type="submit">View submitted evidence</button></p></form>';
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
        wp_nonce_field(self::ACTION);
        echo '<input type="hidden" name="action" value="derma_vault_member_review">'
            . '<input type="hidden" name="member_id" value="' . esc_attr((string) $memberId) . '">'
            . '<p><label>Rejection reason<br><textarea name="reason" rows="4" cols="50"></textarea></label></p>'
            . '<p><button class="button button-primary" name="review_action" value="approve">Approve</button> '
            . '<button class="button" name="review_action" value="reject">Reject</button></p></form>';
    }

    private function detailRow(string $label, string $value): void
    {
        echo '<dt>' . esc_html($label) . '</dt><dd>' . esc_html($value) . '</dd>';
    }

    private static function maskIdentifier(string $identifier): string
    {
        $length = strlen($identifier);
        if ($length <= 4) {
            return str_repeat('•', $length);
        }

        return substr($identifier, 0, 2) . str_repeat('•', $length - 4) . substr($identifier, -2);
    }

    private function authorize(string $nonce, bool $verifyNonce = true): void
    {
        if (! current_user_can('manage_options') || ($verifyNonce && wp_verify_nonce($nonce, self::ACTION) === false)) {
            wp_die('Unauthorized member action.');
        }
    }

    private function authorizeEvidenceView(int $memberId, string $nonce): void
    {
        if (
            $memberId < 1
            || ! current_user_can('manage_options')
            || wp_verify_nonce($nonce, $this->evidenceNonceAction($memberId)) === false
        ) {
            wp_die('Unauthorized registration evidence action.');
        }
    }

    private function evidenceNonceAction(int $memberId): string
    {
        return 'derma-vault-evidence-view-' . $memberId;
    }
}
