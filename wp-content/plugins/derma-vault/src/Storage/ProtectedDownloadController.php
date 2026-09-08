<?php

declare(strict_types=1);

namespace DermaVault\Storage;

use Closure;
use DermaVault\Membership\AccessPolicy;
use Throwable;

final class ProtectedDownloadController
{
    private const URL_TTL_SECONDS = 120;

    /**
     * @param Closure(int): ?array{object_key: string, is_published: bool, can_view?: bool} $materialForId
     * @param null|Closure(int, int, string): void $auditView
     * @param null|Closure(int, int): void $recordView
     */
    public function __construct(
        private readonly ObjectStorage $storage,
        private readonly AccessPolicy $accessPolicy,
        private readonly Closure $materialForId,
        private readonly ?Closure $auditView = null,
        private readonly ?Closure $identityForUser = null,
        private readonly ?Closure $recordView = null,
    ) {
    }

    public function view(int $materialId, int $userId): \WP_REST_Response
    {
        if ($userId <= 0) {
            if (! $this->audit($materialId, $userId, 'denied_authentication')) {
                return $this->response(['code' => 'material_unavailable'], 503);
            }

            return $this->response(['code' => 'authentication_required'], 401);
        }

        if (! $this->accessPolicy->canViewProtectedContent($userId)) {
            if (! $this->audit($materialId, $userId, 'denied_membership')) {
                return $this->response(['code' => 'material_unavailable'], 503);
            }

            return $this->response(['code' => 'access_denied'], 403);
        }

        $material = ($this->materialForId)($materialId);
        if ($material === null || ! $material['is_published'] || ($material['can_view'] ?? true) !== true) {
            if (! $this->audit($materialId, $userId, 'denied_material')) {
                return $this->response(['code' => 'material_unavailable'], 503);
            }

            return $this->response(['code' => 'material_unavailable'], 404);
        }

        if (! self::isMaterialKey($material['object_key'])) {
            if (! $this->audit($materialId, $userId, 'denied_material')) {
                return $this->response(['code' => 'material_unavailable'], 503);
            }

            return $this->response(['code' => 'material_unavailable'], 404);
        }

        if (! $this->audit($materialId, $userId, 'granted')) {
            return $this->response(['code' => 'material_unavailable'], 503);
        }

        try {
            $url = $this->storage->temporaryUrl($material['object_key'], self::URL_TTL_SECONDS);
        } catch (Throwable) {
            return $this->response(['code' => 'material_unavailable'], 503);
        }

        try {
            if ($this->recordView !== null) {
                ($this->recordView)($materialId, $userId);
            }
        } catch (Throwable) {
            // Usage metrics must never prevent an approved member from opening a protected file.
        }

        $identity = $this->identityForUser !== null ? ($this->identityForUser)($userId) : [];
        return $this->response([
            'url' => (string) $url,
            'mimeType' => (string) ($material['mime_type'] ?? 'application/pdf'),
            'downloadAllowed' => ($material['download_allowed'] ?? false) === true,
            'expiresAt' => time() + self::URL_TTL_SECONDS,
            'watermark' => [
                'name' => (string) ($identity['name'] ?? ''),
                'hospital' => (string) ($identity['hospital'] ?? ''),
                'viewedAt' => gmdate('c'),
            ],
        ], 200);
    }

    /** @param array<string, mixed> $data */
    private function response(array $data, int $status): \WP_REST_Response
    {
        return new \WP_REST_Response($data, $status);
    }

    private function audit(int $materialId, int $userId, string $result): bool
    {
        try {
            if ($this->auditView !== null) {
                ($this->auditView)($materialId, $userId, $result);
            }
        } catch (Throwable) {
            return false;
        }

        return true;
    }

    private static function isMaterialKey(string $key): bool
    {
        return S3ObjectStorage::isMaterialKey($key);
    }
}
