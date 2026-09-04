<?php

declare(strict_types=1);

namespace DermaVault\Content;

use DateTimeImmutable;

final class PublicationPolicy
{
    public function isVisible(DateTimeImmutable $now, ?DateTimeImmutable $from, ?DateTimeImmutable $until): bool
    {
        if ($from !== null && $now < $from) {
            return false;
        }

        return $until === null || $now < $until;
    }
}
