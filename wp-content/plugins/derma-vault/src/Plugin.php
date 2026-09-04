<?php

declare(strict_types=1);

namespace DermaVault;

use DermaVault\Database\Migrations;
use DermaVault\Audit\AuditLogger;
use DermaVault\Membership\AccessPolicy;
use DermaVault\Membership\RegistrationService;
use DermaVault\Content\AdminFields;
use DermaVault\Content\ContentTypes;
use DermaVault\Content\MaterialUpload;
use DermaVault\Content\PublicationPolicy;
use DermaVault\Search\RelevanssiIntegration;
use DermaVault\Storage\EvidenceRetention;
use DermaVault\Storage\ProtectedDownloadController;
use DermaVault\Storage\S3ObjectStorage;
use InvalidArgumentException;

final class Plugin
{
    public const MEMBERSHIP_STATUS_META_KEY = 'derma_membership_status';

    public static function boot(): void
    {
        (new Migrations())->upgradeIfNeeded();
        add_action('rest_api_init', [self::class, 'registerRoutes']);
        add_action('init', static function (): void {
            (new ContentTypes())->register();
        });
        (new AdminFields())->register();
        add_action('before_delete_post', static function (int $postId): void {
            (new MaterialUpload(S3ObjectStorage::fromEnvironment()))->deletePermanently($postId);
        });
        (new RelevanssiIntegration(self::accessPolicy(), new PublicationPolicy()))->register();
        add_action(EvidenceRetention::CRON_HOOK, static function (): void {
            (new EvidenceRetention(S3ObjectStorage::fromEnvironment()))->deleteExpiredEvidence();
        });
    }

    public static function activate(): void
    {
        (new Migrations())->migrate();
        (new EvidenceRetention(S3ObjectStorage::fromEnvironment()))->schedule();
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

        register_rest_route('derma-vault/v1', '/materials/(?P<id>\\d+)/view', [
            'methods' => 'GET',
            'permission_callback' => static fn (): bool => is_user_logged_in(),
            'callback' => static function (object $request): \WP_REST_Response {
                return self::protectedDownloadController()->view(
                    (int) $request->get_param('id'),
                    get_current_user_id(),
                );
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

    private static function protectedDownloadController(): ProtectedDownloadController
    {
        return new ProtectedDownloadController(
            S3ObjectStorage::fromEnvironment(),
            self::accessPolicy(),
            static function (int $materialId): ?array {
                $post = get_post($materialId);
                if ($post === null || $post->post_type !== 'dv_material' || $post->post_status !== 'publish') {
                    return null;
                }

                $from = (string) get_post_meta($materialId, 'derma_visible_from', true);
                $until = (string) get_post_meta($materialId, 'derma_visible_until', true);
                $now = time();
                if (($from !== '' && strtotime($from) > $now) || ($until !== '' && strtotime($until) < $now)) {
                    return null;
                }

                return [
                    'object_key' => (string) get_post_meta($materialId, 'derma_object_key', true),
                    'is_published' => true,
                    'can_view' => get_post_meta($materialId, 'derma_allow_view', true) !== '0',
                ];
            },
            static function (int $materialId, int $userId, string $result): void {
                (new AuditLogger())->logProtectedMaterialAccess($userId, $materialId, $result);
            },
        );
    }
}
