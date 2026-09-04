<?php

declare(strict_types=1);

namespace DermaVault\Tests\Unit\Content;

use DateTimeImmutable;
use DermaVault\Content\PublicationPolicy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PublicationPolicyTest extends TestCase
{
    private PublicationPolicy $policy;

    protected function setUp(): void
    {
        $this->policy = new PublicationPolicy();
    }

    #[DataProvider('visibilityCases')]
    public function testVisibility(string $now, ?string $from, ?string $until, bool $expected): void
    {
        self::assertSame($expected, $this->policy->isVisible($this->date($now), $this->dateOrNull($from), $this->dateOrNull($until)));
    }

    /** @return iterable<string, array{string, ?string, ?string, bool}> */
    public static function visibilityCases(): iterable
    {
        yield 'before start is hidden' => ['2026-09-04 09:59:59', '2026-09-04 10:00:00', null, false];
        yield 'at start is visible' => ['2026-09-04 10:00:00', '2026-09-04 10:00:00', null, true];
        yield 'at end is hidden' => ['2026-09-04 11:00:00', null, '2026-09-04 11:00:00', false];
        yield 'without limits is visible' => ['2026-09-04 10:00:00', null, null, true];
    }

    private function date(string $value): DateTimeImmutable
    {
        return new DateTimeImmutable($value);
    }

    private function dateOrNull(?string $value): ?DateTimeImmutable
    {
        return $value === null ? null : $this->date($value);
    }
}
