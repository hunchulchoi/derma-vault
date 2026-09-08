<?php

declare(strict_types=1);

namespace DermaVault\Search;

use DateTimeImmutable;
use DermaVault\Content\ContentTypes;
use DermaVault\Content\PublicationPolicy;
use DermaVault\Membership\AccessPolicy;
use WP_Query;
use WP_REST_Request;
use WP_REST_Response;

final class SearchSuggest
{
    private const MIN_QUERY_LENGTH = 2;
    private const LIMIT = 8;

    /** @var array<string, string> */
    private const TYPE_LABELS = [
        'dv_video' => '영상',
        'dv_material' => '자료',
        'dv_seminar' => '세미나',
        'dv_notice' => '공지',
    ];

    public function __construct(
        private readonly AccessPolicy $accessPolicy,
        private readonly PublicationPolicy $publicationPolicy,
    ) {
    }

    public function handle(WP_REST_Request $request): WP_REST_Response
    {
        if (! $this->accessPolicy->canViewProtectedContent(get_current_user_id())) {
            return new WP_REST_Response(['suggestions' => []], 200);
        }

        $query = trim((string) $request->get_param('q'));
        if (mb_strlen($query) < self::MIN_QUERY_LENGTH) {
            return new WP_REST_Response(['suggestions' => []], 200);
        }

        $type = (string) $request->get_param('type');
        $types = ContentTypes::PROTECTED_TYPES;
        if ($type !== '') {
            if (! in_array($type, ContentTypes::PROTECTED_TYPES, true)) {
                return new WP_REST_Response(['suggestions' => []], 200);
            }
            $types = [$type];
        }

        $posts = $this->findCandidates($query, $types);
        $now = new DateTimeImmutable('now');
        $suggestions = [];
        foreach ($posts as $post) {
            if (! $this->isVisible($post, $now)) {
                continue;
            }
            $postType = (string) $post->post_type;
            $suggestions[] = [
                'id' => (int) $post->ID,
                'title' => html_entity_decode(get_the_title($post), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                'type' => $postType,
                'typeLabel' => self::TYPE_LABELS[$postType] ?? $postType,
                'url' => get_permalink($post) ?: '',
            ];
            if (count($suggestions) >= self::LIMIT) {
                break;
            }
        }

        return new WP_REST_Response(['suggestions' => $suggestions], 200);
    }

    /** @param list<string> $types @return list<\WP_Post> */
    private function findCandidates(string $query, array $types): array
    {
        if (function_exists('relevanssi_do_query')) {
            $relevanssiHits = $this->relevanssiSearch($query, $types);
            if ($relevanssiHits !== []) {
                return $relevanssiHits;
            }
        }

        return $this->titleFallback($query, $types);
    }

    /** @param list<string> $types @return list<\WP_Post> */
    private function relevanssiSearch(string $query, array $types): array
    {
        $wpQuery = new WP_Query([
            's' => $query,
            'post_type' => $types,
            'post_status' => 'publish',
            'posts_per_page' => self::LIMIT * 3,
            'relevanssi' => true,
            'no_found_rows' => true,
            'ignore_sticky_posts' => true,
            'suppress_filters' => false,
        ]);

        $posts = $wpQuery->posts;
        if (! is_array($posts) || $posts === []) {
            return [];
        }

        return array_values(array_filter(
            $posts,
            static fn ($post): bool => $post instanceof \WP_Post,
        ));
    }

    /** @param list<string> $types @return list<\WP_Post> */
    private function titleFallback(string $query, array $types): array
    {
        global $wpdb;
        $like = '%' . $wpdb->esc_like($query) . '%';
        $placeholders = implode(',', array_fill(0, count($types), '%s'));
        $sql = $wpdb->prepare(
            "SELECT ID FROM {$wpdb->posts}
             WHERE post_status = 'publish'
               AND post_type IN ({$placeholders})
               AND post_title LIKE %s
             ORDER BY post_date DESC
             LIMIT %d",
            [...$types, $like, self::LIMIT * 3],
        );
        if (! is_string($sql)) {
            return [];
        }
        $ids = array_map('intval', $wpdb->get_col($sql));
        if ($ids === []) {
            return [];
        }

        return get_posts([
            'post_type' => $types,
            'post_status' => 'publish',
            'post__in' => $ids,
            'orderby' => 'post__in',
            'posts_per_page' => count($ids),
            'suppress_filters' => true,
            'no_found_rows' => true,
        ]);
    }

    private function isVisible(object $post, DateTimeImmutable $now): bool
    {
        $postId = (int) ($post->ID ?? 0);
        if ($postId <= 0 || ! in_array((string) ($post->post_type ?? ''), ContentTypes::PROTECTED_TYPES, true)) {
            return false;
        }

        return $this->publicationPolicy->isVisible(
            $now,
            $this->dateOrNull((string) get_post_meta($postId, 'derma_visible_from', true)),
            $this->dateOrNull((string) get_post_meta($postId, 'derma_visible_until', true)),
        );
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
