<?php

declare(strict_types=1);

namespace DermaVault\Security;

use Closure;
use DateTimeImmutable;

/** WordPress bindings for login throttling. */
final class SecurityFeatures
{
    /** Run after WordPress's priority-20 credential authenticators. */
    public const AUTHENTICATION_FILTER_PRIORITY = 99;

    private const TRANSIENT_PREFIX = 'derma_vault_login_rate_';

    private readonly LoginRateLimiter $limiter;

    /** @var Closure(): string */
    private readonly Closure $remoteAddress;

    public function __construct(?LoginRateLimiter $limiter = null, ?Closure $remoteAddress = null)
    {
        $this->limiter = $limiter ?? new LoginRateLimiter(self::wordpressMutator());
        $this->remoteAddress = $remoteAddress ?? static fn (): string => (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    }

    public function register(): void
    {
        add_filter('authenticate', [$this, 'rejectBlockedAuthentication'], self::AUTHENTICATION_FILTER_PRIORITY, 3);
        add_action('wp_login_failed', [$this, 'recordFailedLogin']);
        add_action('wp_login', [$this, 'clearFailuresAfterLogin'], 10, 2);
        add_action('admin_init', [$this, 'blockNonStaffAdminAccess']);
        add_filter('login_redirect', [$this, 'redirectNonStaffAfterLogin'], 10, 3);
    }

    /** Keep /wp-admin for editors/admins only. Members use the front site. */
    public function blockNonStaffAdminAccess(): void
    {
        if (wp_doing_ajax()) {
            return;
        }

        $page = (string) ($GLOBALS['pagenow'] ?? '');
        // Registration and other intentional front-door POSTs use admin-post.php.
        if ($page === 'admin-post.php') {
            return;
        }

        if (! is_user_logged_in() || current_user_can('edit_posts')) {
            return;
        }

        wp_safe_redirect($this->frontDestinationFor(get_current_user_id()));
        exit;
    }

    /**
     * @param string $redirect
     * @param string $requested
     * @param \WP_User|\WP_Error $user
     */
    public function redirectNonStaffAfterLogin(string $redirect, string $requested, mixed $user): string
    {
        if (! $user instanceof \WP_User || user_can($user, 'edit_posts')) {
            return $redirect;
        }

        return $this->frontDestinationFor((int) $user->ID);
    }

    private function frontDestinationFor(int $userId): string
    {
        $status = (string) get_user_meta($userId, 'derma_membership_status', true);
        if ($status === 'approved') {
            return home_url('/');
        }

        return home_url('/pending/');
    }

    public function rejectBlockedAuthentication(mixed $user, string $username, string $password): mixed
    {
        if (trim($username) === '' || $password === '') {
            return $user;
        }

        $result = $this->limiter->isBlocked($this->keyFor($username), new DateTimeImmutable('now'));

        if (! $result->allowed) {
            return new \WP_Error(
                'derma_vault_login_rate_limited',
                'Too many failed sign-in attempts. Please try again later.',
            );
        }

        return $user;
    }

    public function recordFailedLogin(string $username): void
    {
        if (trim($username) === '') {
            return;
        }

        $this->limiter->attempt($this->keyFor($username), new DateTimeImmutable('now'));
    }

    public function clearFailuresAfterLogin(string $userLogin, mixed $user): void
    {
        $key = self::transientKey($this->keyFor($userLogin));
        delete_transient($key);
    }

    public function keyFor(string $username): string
    {
        $account = strtolower(trim($username));
        $remoteAddress = ($this->remoteAddress)();
        $ip = filter_var($remoteAddress, FILTER_VALIDATE_IP) === false ? 'unknown' : $remoteAddress;

        return hash('sha256', "derma-vault-login-v1\0{$account}\0{$ip}");
    }

    /** @return Closure(string, Closure(array): array): AttemptResult */
    private static function wordpressMutator(): Closure
    {
        return static function (string $key, Closure $change): AttemptResult {
            global $wpdb;

            $lockName = 'dv-login-' . substr($key, 0, 32);
            $acquired = (int) $wpdb->get_var(
                $wpdb->prepare('SELECT GET_LOCK(%s, %d)', $lockName, 5),
            );

            if ($acquired !== 1) {
                return new AttemptResult(false, 5, (new DateTimeImmutable('now'))->modify('+1 minute'));
            }

            try {
                $stored = get_transient(self::transientKey($key));
                $attempts = is_array($stored) ? $stored : [];
                [$next, $result] = $change($attempts);

                if ($next === []) {
                    delete_transient(self::transientKey($key));
                } else {
                    set_transient(self::transientKey($key), $next, 15 * MINUTE_IN_SECONDS);
                }

                return $result;
            } finally {
                $wpdb->get_var($wpdb->prepare('SELECT RELEASE_LOCK(%s)', $lockName));
            }
        };
    }

    private static function transientKey(string $key): string
    {
        return self::TRANSIENT_PREFIX . $key;
    }
}
