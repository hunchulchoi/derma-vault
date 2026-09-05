<?php

declare(strict_types=1);

namespace DermaVault\Security;

use Closure;
use DateTimeImmutable;

/**
 * Limits failed authentication attempts for one normalized account and IP.
 *
 * The supplied mutator must serialize access for a key.  This keeps the
 * decision and recorded failure in one critical section when backed by
 * WordPress persistence.
 */
final class LoginRateLimiter
{
    /** @var Closure(string, Closure(array): array): AttemptResult */
    private readonly Closure $mutate;

    /**
     * @param Closure(string, Closure(array): array): AttemptResult $mutate
     */
    public function __construct(Closure $mutate)
    {
        $this->mutate = $mutate;
    }

    public function attempt(string $key, DateTimeImmutable $now): AttemptResult
    {
        return ($this->mutate)($key, function (array $attempts) use ($now): array {
            [$recent, $result] = $this->evaluate($attempts, $now);

            if (! $result->allowed) {
                return [$recent, $result];
            }

            $recent[] = $now->getTimestamp();

            return [$recent, new AttemptResult(true, count($recent), null)];
        });
    }

    public function isBlocked(string $key, DateTimeImmutable $now): AttemptResult
    {
        return ($this->mutate)($key, function (array $attempts) use ($now): array {
            [$recent, $result] = $this->evaluate($attempts, $now);

            return [$recent, $result];
        });
    }

    /** @param list<int> $attempts
     *  @return array{0: list<int>, 1: AttemptResult}
     */
    private function evaluate(array $attempts, DateTimeImmutable $now): array
    {
        $windowStartedAt = $now->getTimestamp() - 900;
        $recent = array_values(array_filter(
            $attempts,
            static fn (mixed $attempt): bool => is_int($attempt) && $attempt > $windowStartedAt,
        ));

        if (count($recent) < 5) {
            return [$recent, new AttemptResult(true, count($recent), null)];
        }

        return [
            $recent,
            new AttemptResult(false, 5, (new DateTimeImmutable('@' . min($recent)))->modify('+15 minutes')),
        ];
    }
}

// phpcs:disable PSR1.Classes.ClassDeclaration.MultipleClasses
final class AttemptResult
{
    public function __construct(
        public readonly bool $allowed,
        public readonly int $failureCount,
        public readonly ?DateTimeImmutable $retryAfter,
    ) {
    }
}
// phpcs:enable
