<?php

declare(strict_types=1);

namespace DermaVault;

use DermaVault\Database\Migrations;
use DermaVault\Membership\AccessPolicy;
use DermaVault\Membership\RegistrationService;
use InvalidArgumentException;

final class Plugin
{
    public const MEMBERSHIP_STATUS_META_KEY = 'derma_membership_status';

    public static function boot(): void
    {
        add_action('rest_api_init', [self::class, 'registerRoutes']);
    }

    public static function activate(): void
    {
        (new Migrations())->migrate();
    }

    public static function registerRoutes(): void
    {
        register_rest_route('derma-vault/v1', '/register', [
            'methods' => 'POST',
            'permission_callback' => static fn (object $request): bool => wp_verify_nonce(
                (string) $request->get_header('X-WP-Nonce'),
                'wp_rest',
            ),
            'callback' => static function (object $request): array {
                try {
                    $userId = (new RegistrationService())->register($request->get_params());
                } catch (InvalidArgumentException $exception) {
                    return ['error' => $exception->getMessage()];
                }

                return ['user_id' => $userId, 'status' => 'pending'];
            },
        ]);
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
