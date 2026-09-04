<?php

declare(strict_types=1);

namespace DermaVault\Membership;

enum Status: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Suspended = 'suspended';
}
