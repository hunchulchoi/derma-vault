<?php

declare(strict_types=1);

namespace DermaVault\Tests\Unit\Membership;

use DermaVault\Membership\AccessPolicy;
use DermaVault\Membership\Status;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class AccessPolicyTest extends TestCase
{
    #[DataProvider('membershipStatuses')]
    public function testOnlyApprovedMemberCanViewProtectedContent(Status $status, bool $expected): void
    {
        $policy = new AccessPolicy(static fn (int $userId): string => $status->value);

        self::assertSame($expected, $policy->canViewProtectedContent(7));
    }

    /**
     * @return array<string, array{Status, bool}>
     */
    public static function membershipStatuses(): array
    {
        return [
            'pending member' => [Status::Pending, false],
            'approved member' => [Status::Approved, true],
            'rejected member' => [Status::Rejected, false],
            'suspended member' => [Status::Suspended, false],
        ];
    }
}
