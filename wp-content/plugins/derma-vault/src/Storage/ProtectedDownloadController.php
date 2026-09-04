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
     * @param null|Closure(int, int): void $auditView
     */
    public function __construct(
        private readonly ObjectStorage $storage,
        private readonly AccessPolicy $accessPolicy,
        private readonly Closure $materialForId,
        private readonly ?Closure $auditView = null,
    ) {
    }

    public function view(int $materialId, int $userId): \WP_REST_Response
    {
        if ($userId <= 0) {
            return $this->response(['code' => 'authentication_required'], 401);
        }

        if (! $this->accessPolicy->canViewProtectedContent($userId)) {
            return $this->response(['code' => 'access_denied'], 403);
        }

        $material = ($this->materialForId)($materialId);
        if ($material === null || ! $material['is_published'] || ($material['can_view'] ?? true) !== true) {
            return $this->response(['code' => 'material_unavailable'], 404);
        }

        if (! str_starts_with($material['object_key'], 'materials/')) {
            return $this->response(['code' => 'material_unavailable'], 404);
        }

        try {
            if ($this->auditView !== null) {
                ($this->auditView)($materialId, $userId);
            }

            $url = $this->storage->temporaryUrl($material['object_key'], self::URL_TTL_SECONDS);
        } catch (Throwable) {
            return $this->response(['code' => 'material_unavailable'], 503);
        }

        return $this->response(['url' => (string) $url], 200);
    }

    /** @param array<string, string> $data */
    private function response(array $data, int $status): \WP_REST_Response
    {
        return new \WP_REST_Response($data, $status);
    }
}
