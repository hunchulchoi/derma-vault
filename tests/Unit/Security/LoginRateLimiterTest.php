<?php

declare(strict_types=1);

namespace DermaVault\Tests\Unit\Security;

use PHPUnit\Framework\TestCase;
use DateTimeImmutable;
use DermaVault\Security\LoginRateLimiter;
use DermaVault\Security\SecurityFeatures;

final class LoginRateLimiterTest extends TestCase
{
    public function test_login_rate_limiter_is_available(): void
    {
        self::assertTrue(class_exists(\DermaVault\Security\LoginRateLimiter::class));
    }

    public function test_sixth_failed_attempt_is_blocked_for_fifteen_minutes(): void
    {
        $state = [];
        $limiter = new LoginRateLimiter(
            static function (string $key, \Closure $change) use (&$state): \DermaVault\Security\AttemptResult {
                [$state[$key], $result] = $change($state[$key] ?? []);

                return $result;
            },
        );
        $now = new DateTimeImmutable('2026-09-05T00:00:00+00:00');

        for ($attempt = 0; $attempt < 5; $attempt++) {
            self::assertTrue($limiter->attempt('account-and-ip', $now)->allowed);
        }

        $blocked = $limiter->attempt('account-and-ip', $now);

        self::assertFalse($blocked->allowed);
        self::assertSame(5, $blocked->failureCount);
        self::assertSame('2026-09-05T00:15:00+00:00', $blocked->retryAfter?->format(DATE_ATOM));
    }

    public function test_pre_authentication_check_does_not_consume_a_failure(): void
    {
        $state = [];
        $limiter = new LoginRateLimiter(
            static function (string $key, \Closure $change) use (&$state): \DermaVault\Security\AttemptResult {
                [$state[$key], $result] = $change($state[$key] ?? []);

                return $result;
            },
        );
        $now = new DateTimeImmutable('2026-09-05T00:00:00+00:00');

        for ($attempt = 0; $attempt < 4; $attempt++) {
            $limiter->attempt('account-and-ip', $now);
        }

        self::assertTrue($limiter->isBlocked('account-and-ip', $now)->allowed);
        self::assertTrue($limiter->attempt('account-and-ip', $now)->allowed);
        self::assertFalse($limiter->attempt('account-and-ip', $now)->allowed);
    }

    public function test_security_features_register_wordpress_login_hooks(): void
    {
        $limiter = new LoginRateLimiter(
            static fn (string $key, \Closure $change): \DermaVault\Security\AttemptResult => $change([])[1],
        );
        $features = new SecurityFeatures($limiter, static fn (): string => '203.0.113.10');

        $features->register();

        self::assertArrayHasKey('authenticate', $GLOBALS['derma_vault_test_filters']);
        self::assertArrayHasKey('wp_login_failed', $GLOBALS['derma_vault_test_actions']);
        self::assertArrayHasKey('wp_login', $GLOBALS['derma_vault_test_actions']);
        self::assertNotSame($features->keyFor('first@example.test'), $features->keyFor('second@example.test'));
    }

    public function test_blocking_filter_runs_after_core_credential_authenticators(): void
    {
        self::assertSame(99, SecurityFeatures::AUTHENTICATION_FILTER_PRIORITY);
    }
}
