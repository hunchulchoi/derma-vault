<?php

declare(strict_types=1);

namespace DermaVault;

use DateTimeImmutable;
use DermaVault\Database\Migrations;
use DermaVault\Admin\AdminDashboardPage;
use DermaVault\Audit\AuditLogger;
use DermaVault\Membership\AccessPolicy;
use DermaVault\Membership\AdminMemberPage;
use DermaVault\Membership\RegistrationService;
use DermaVault\Membership\RegistrationSubmissionHandler;
use DermaVault\Content\AdminFields;
use DermaVault\Content\ContentTypes;
use DermaVault\Content\MaterialUpload;
use DermaVault\Content\PublicationPolicy;
use DermaVault\Search\RelevanssiIntegration;
use DermaVault\Search\SearchSuggest;
use DermaVault\Storage\EvidenceRetention;
use DermaVault\Storage\ProtectedDownloadController;
use DermaVault\Storage\S3ObjectStorage;

final class Plugin
{
    public const MEMBERSHIP_STATUS_META_KEY = 'derma_membership_status';

    public static function boot(): void
    {
        (new Migrations())->upgradeIfNeeded();
        (new \DermaVault\Security\SecurityFeatures())->register();
        (new AdminDashboardPage())->register();
        (new AdminMemberPage(new RegistrationService()))->register();
        (new \DermaVault\Audit\AdminAuditPage())->register();
        add_action('rest_api_init', [self::class, 'registerRoutes']);
        add_filter('oembed_response_data', static function (array $data, object $post): array|false {
            return in_array($post->post_type, ContentTypes::PROTECTED_TYPES, true) ? false : $data;
        }, 10, 2);
        add_filter('wp_sitemaps_post_types', static function (array $types): array {
            return array_diff_key($types, array_flip(ContentTypes::PROTECTED_TYPES));
        });
        add_action('init', static function (): void {
            (new ContentTypes())->register();
        });
        (new AdminFields())->register();
        add_action('admin_post_dv_register', static function (): never {
            (new RegistrationSubmissionHandler(
                new RegistrationService(),
                S3ObjectStorage::fromEnvironment(),
            ))->handle();
        });
        add_action('admin_post_nopriv_dv_register', static function (): never {
            (new RegistrationSubmissionHandler(
                new RegistrationService(),
                S3ObjectStorage::fromEnvironment(),
            ))->handle();
        });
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
            ) !== false,
            // Registration requires a server-verified multipart evidence upload; this
            // legacy JSON route must never accept a caller-supplied object key.
            'callback' => static fn (object $request): array => ['error' => 'Use the registration form.'],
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

        register_rest_route('derma-vault/v1', '/search/suggest', [
            'methods' => 'GET',
            'permission_callback' => static fn (): bool => is_user_logged_in(),
            'args' => [
                'q' => [
                    'type' => 'string',
                    'required' => true,
                    'sanitize_callback' => 'sanitize_text_field',
                ],
                'type' => [
                    'type' => 'string',
                    'required' => false,
                    'default' => '',
                    'sanitize_callback' => 'sanitize_key',
                ],
            ],
            'callback' => static fn (object $request): \WP_REST_Response => (new SearchSuggest(
                self::accessPolicy(),
                new PublicationPolicy(),
            ))->handle($request),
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

                $rawFrom = (string) get_post_meta($materialId, 'derma_visible_from', true);
                $rawUntil = (string) get_post_meta($materialId, 'derma_visible_until', true);
                $from = self::metaDate($rawFrom);
                $until = self::metaDate($rawUntil);
                if (($rawFrom !== '' && $from === null) || ($rawUntil !== '' && $until === null)) {
                    return null;
                }
                if (! (new PublicationPolicy())->isVisible(new DateTimeImmutable('now'), $from, $until)) {
                    return null;
                }

                return [
                    'object_key' => (string) get_post_meta($materialId, 'derma_object_key', true),
                    'is_published' => true,
                    'can_view' => get_post_meta($materialId, 'derma_allow_view', true) !== '0',
                    'mime_type' => (string) get_post_meta($materialId, 'derma_mime_type', true),
                    'download_allowed' => get_post_meta($materialId, 'derma_download_allowed', true) === '1',
                ];
            },
            static function (int $materialId, int $userId, string $result): void {
                (new AuditLogger())->logProtectedMaterialAccess($userId, $materialId, $result);
            },
            static function (int $userId): array {
                $user = get_userdata($userId);

                return [
                    'name' => $user === false ? '' : (string) $user->display_name,
                    'hospital' => (string) get_user_meta($userId, 'derma_hospital', true),
                ];
            },
            static function (int $materialId, int $userId): void {
                $views = absint((string) get_post_meta($materialId, 'derma_view_count', true));
                update_post_meta($materialId, 'derma_view_count', (string) ($views + 1));
            },
        );
    }

    private static function metaDate(string $value): ?DateTimeImmutable
    {
        if ($value === '') {
            return null;
        }

        try {
            return new DateTimeImmutable($value);
        } catch (\Exception) {
            return null;
        }
    }
}
