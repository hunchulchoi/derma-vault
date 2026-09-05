<?php

declare(strict_types=1);

namespace DermaVault\Content;

final class ContentTypes
{
    /** @var list<string> */
    public const PROTECTED_TYPES = ['dv_video', 'dv_material', 'dv_seminar', 'dv_notice'];

    public function register(): void
    {
        foreach (self::PROTECTED_TYPES as $postType) {
            register_post_type($postType, [
                'label' => $this->labelFor($postType),
                'public' => true,
                'publicly_queryable' => false,
                'exclude_from_search' => true,
                'has_archive' => false,
                'rewrite' => false,
                'show_ui' => true,
                // Protected content must not be enumerable through public REST endpoints.
                // The classic editor remains available to authorized administrators.
                'show_in_rest' => false,
                'supports' => ['title', 'editor'],
                'capability_type' => 'post',
                'map_meta_cap' => true,
            ]);
        }

        register_taxonomy('dv_video_category', ['dv_video'], $this->taxonomyArgs('Video categories'));
        register_taxonomy('dv_material_product', ['dv_material'], $this->taxonomyArgs('Material products'));
        register_taxonomy('dv_material_type', ['dv_material'], $this->taxonomyArgs('Material types'));
    }

    /** @return array<string, mixed> */
    private function taxonomyArgs(string $label): array
    {
        return [
            'label' => $label,
            'public' => false,
            'show_ui' => true,
            'show_in_rest' => true,
            'hierarchical' => true,
        ];
    }

    private function labelFor(string $postType): string
    {
        return match ($postType) {
            'dv_video' => 'Videos',
            'dv_material' => 'Materials',
            'dv_seminar' => 'Seminars',
            'dv_notice' => 'Notices',
        };
    }
}
