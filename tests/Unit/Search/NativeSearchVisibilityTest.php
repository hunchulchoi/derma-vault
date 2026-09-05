<?php

declare(strict_types=1);

namespace DermaVault\Tests\Unit\Search;

use DermaVault\Content\PublicationPolicy;
use DermaVault\Membership\AccessPolicy;
use DermaVault\Search\RelevanssiIntegration;
use PHPUnit\Framework\TestCase;

final class NativeSearchVisibilityTest extends TestCase
{
    protected function setUp(): void
    {
        derma_vault_test_reset();
        $GLOBALS['derma_vault_test_posts'] = [
            31 => ['post_type' => 'dv_video'],
            32 => ['post_type' => 'post'],
            33 => ['post_type' => 'dv_notice'],
            34 => ['post_type' => 'dv_material'],
            35 => ['post_type' => 'dv_seminar'],
        ];
        update_post_meta(33, 'derma_visible_from', gmdate('Y-m-d H:i:s', time() + 3600));
        update_post_meta(34, 'derma_visible_until', gmdate('Y-m-d H:i:s'));
        update_post_meta(35, 'derma_visible_from', gmdate('Y-m-d H:i:s', time() + 3600));
    }

    public function testNativeSearchRemovesProtectedResultsForPendingMember(): void
    {
        $search = $this->searchFor('pending');

        $results = $search->filterNativeResults($this->results(), new NativeSearchQuery());

        self::assertSame([32], $this->ids($results));
    }

    public function testNativeSearchKeepsOnlyApprovedAndInPublicationWindowProtectedResults(): void
    {
        $search = $this->searchFor('approved');

        $results = $search->filterNativeResults($this->results(), new NativeSearchQuery());

        self::assertSame([31, 32], $this->ids($results));
    }

    private function searchFor(string $status): RelevanssiIntegration
    {
        return new RelevanssiIntegration(
            new AccessPolicy(static fn (int $userId): string => $status),
            new PublicationPolicy(),
        );
    }

    /** @return list<object> */
    private function results(): array
    {
        return [
            (object) ['ID' => 31, 'post_status' => 'publish'],
            (object) ['ID' => 32, 'post_status' => 'publish'],
            (object) ['ID' => 33, 'post_status' => 'publish'],
            (object) ['ID' => 34, 'post_status' => 'publish'],
            (object) ['ID' => 35, 'post_status' => 'publish'],
        ];
    }

    /** @param list<object> $results @return list<int> */
    private function ids(array $results): array
    {
        return array_map(static fn (object $post): int => $post->ID, $results);
    }
}

final class NativeSearchQuery
{
    public function is_search(): bool
    {
        return true;
    }

    public function is_main_query(): bool
    {
        return true;
    }
}
