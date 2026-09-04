<?php

declare(strict_types=1);

namespace DermaVault\Membership;

use Closure;

final class AccessPolicy
{
    /**
     * @param Closure(int): string $statusForUser
     */
    public function __construct(private readonly Closure $statusForUser)
    {
    }

    public function canViewProtectedContent(int $userId): bool
    {
        return ($this->statusForUser)($userId) === Status::Approved->value;
    }
}
