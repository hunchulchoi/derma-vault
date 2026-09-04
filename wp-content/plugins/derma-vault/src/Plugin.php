<?php

declare(strict_types=1);

namespace DermaVault;

use DermaVault\Membership\AccessPolicy;

final class Plugin
{
    public const MEMBERSHIP_STATUS_META_KEY = 'derma_membership_status';

    public static function boot(): void
    {
    }

    public static function accessPolicy(): AccessPolicy
    {
        return new AccessPolicy(
            static fn (int $userId): string => (string) get_user_meta(
                $userId,
                self::MEMBERSHIP_STATUS_META_KEY,
                true,
            ),
        );
    }
}
