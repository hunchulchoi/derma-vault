<?php

declare(strict_types=1);

namespace DermaVault\Search;

use DateTimeImmutable;
use DermaVault\Content\ContentTypes;
use DermaVault\Content\PublicationPolicy;
use DermaVault\Membership\AccessPolicy;

final class RelevanssiIntegration
{
    public function __construct(
        private readonly AccessPolicy $accessPolicy,
        private readonly PublicationPolicy $publicationPolicy,
    ) {
    }

    public function register(): void
    {
        add_filter('relevanssi_content_to_index', [$this, 'addProtectedMetadata'], 10, 2);
        add_filter('relevanssi_hits_filter', [$this, 'filterHits']);
        add_filter('relevanssi_where', [$this, 'limitToPublishedContent']);
        add_filter('the_posts', [$this, 'filterNativeResults'], 10, 2);
        add_filter('pre_option_relevanssi_highlight', static fn (): string => 'mark');
    }

    public function addProtectedMetadata(string $content, object $post): string
    {
        $postId = (int) ($post->ID ?? 0);
        if (! in_array(get_post_type($postId), ['dv_video', 'dv_material', 'dv_notice'], true)) {
            return $content;
        }

        $metadata = [
            (string) get_post_meta($postId, 'derma_presenter', true),
            implode(' ', $this->termNames($postId, 'dv_material_product')),
            implode(' ', $this->termNames($postId, 'dv_material_type')),
        ];

        return trim($content . ' ' . implode(' ', array_filter($metadata)));
    }

    /** @param array{0: list<object>, 1?: mixed} $hits @return array{0: list<object>, 1?: mixed} */
    public function filterHits(array $hits): array
    {
        $userId = get_current_user_id();
        if (! $this->accessPolicy->canViewProtectedContent($userId)) {
            $hits[0] = [];
            return $hits;
        }

        $now = new DateTimeImmutable('now');
        $hits[0] = array_values(array_filter(
            $hits[0],
            fn (object $post): bool => $this->isVisibleResult($post, $now),
        ));

        return $hits;
    }

    public function limitToPublishedContent(string $where): string
    {
        $posts = $GLOBALS['wpdb']->posts;
        $postMeta = $GLOBALS['wpdb']->postmeta;

        return $where
            . " AND relevanssi.doc IN (SELECT ID FROM {$posts} WHERE post_status = 'publish')"
            . $this->periodExclusion($postMeta, 'visible_from', '>', 'derma_visible_from')
            . $this->periodExclusion($postMeta, 'visible_until', '<=', 'derma_visible_until');
    }

    /** @param list<object> $posts @return list<object> */
    public function filterNativeResults(array $posts, object $query): array
    {
        if (function_exists('relevanssi_do_query') || ! $query->is_search() || ! $query->is_main_query()) {
            return $posts;
        }

        $userId = get_current_user_id();
        $isApproved = $this->accessPolicy->canViewProtectedContent($userId);
        $now = new DateTimeImmutable('now');

        return array_values(array_filter($posts, function (object $post) use ($isApproved, $now): bool {
            if (! in_array(get_post_type((int) ($post->ID ?? 0)), ContentTypes::PROTECTED_TYPES, true)) {
                return true;
            }

            return $isApproved && $this->isVisibleResult($post, $now);
        }));
    }

    private function periodExclusion(string $postMeta, string $alias, string $operator, string $metaKey): string
    {
        return " AND NOT EXISTS (SELECT 1 FROM {$postMeta} {$alias}"
            . " WHERE {$alias}.post_id = relevanssi.doc AND {$alias}.meta_key = '{$metaKey}'"
            . " AND {$alias}.meta_value {$operator} UTC_TIMESTAMP())";
    }

    private function isVisibleResult(object $post, DateTimeImmutable $now): bool
    {
        $postId = (int) ($post->ID ?? 0);
        if ($postId <= 0 || ! in_array(get_post_type($postId), ContentTypes::PROTECTED_TYPES, true)) {
            return false;
        }

        if (($post->post_status ?? '') !== 'publish') {
            return false;
        }

        return $this->publicationPolicy->isVisible(
            $now,
            $this->dateOrNull((string) get_post_meta($postId, 'derma_visible_from', true)),
            $this->dateOrNull((string) get_post_meta($postId, 'derma_visible_until', true)),
        );
    }

    /** @return list<string> */
    private function termNames(int $postId, string $taxonomy): array
    {
        if (! function_exists('wp_get_post_terms')) {
            return [];
        }

        $terms = wp_get_post_terms($postId, $taxonomy, ['fields' => 'names']);
        return is_array($terms) ? array_map('strval', $terms) : [];
    }

    private function dateOrNull(string $value): ?DateTimeImmutable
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
