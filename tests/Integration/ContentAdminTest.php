<?php

declare(strict_types=1);

namespace DermaVault\Tests\Integration;

use DermaVault\Content\AdminFields;
use DermaVault\Content\ContentTypes;
use DermaVault\Content\PublicationPolicy;
use DermaVault\Membership\AccessPolicy;
use DermaVault\Search\RelevanssiIntegration;
use PHPUnit\Framework\TestCase;

final class ContentAdminTest extends TestCase
{
    private AdminFields $fields;

    protected function setUp(): void
    {
        derma_vault_test_reset();
        $this->fields = new AdminFields();
    }

    public function testRegistersProtectedContentTypesAndTaxonomies(): void
    {
        (new ContentTypes())->register();

        self::assertSame(['dv_video', 'dv_material', 'dv_seminar', 'dv_notice'], array_keys($GLOBALS['derma_vault_test_post_types']));
        self::assertSame(['dv_video_category', 'dv_material_product', 'dv_material_type'], array_keys($GLOBALS['derma_vault_test_taxonomies']));
        self::assertTrue($GLOBALS['derma_vault_test_post_types']['dv_material']['public']);
        self::assertFalse($GLOBALS['derma_vault_test_post_types']['dv_material']['publicly_queryable']);
        self::assertFalse($GLOBALS['derma_vault_test_post_types']['dv_material']['show_in_rest']);
        self::assertTrue($GLOBALS['derma_vault_test_post_types']['dv_material']['exclude_from_search']);
        self::assertFalse($GLOBALS['derma_vault_test_post_types']['dv_material']['has_archive']);
    }

    public function testStoresSanitizedVideoMetadataForAuthorizedEditor(): void
    {
        $this->createPost(20, 'dv_video');

        $this->fields->save(20, 'valid-nonce', [
            'vimeo_id' => '<b>123456789</b>',
            'presenter' => '<script>x</script> Dr Kim',
            'duration' => '45 minutes',
            'visible_from' => '2026-09-04 10:00:00',
        ]);

        self::assertSame('123456789', get_post_meta(20, 'derma_vimeo_id', true));
        self::assertSame('Dr Kim', get_post_meta(20, 'derma_presenter', true));
        self::assertSame('45 minutes', get_post_meta(20, 'derma_duration', true));
    }

    public function testRejectsNonHttpsSeminarRegistrationUrlBeforeSaving(): void
    {
        $this->createPost(21, 'dv_seminar');

        $this->expectException(\InvalidArgumentException::class);
        $this->fields->save(21, 'valid-nonce', ['registration_url' => 'http://seminar.example.test/register']);
    }

    public function testRejectsUnauthorizedSaveBeforeChangingMetadata(): void
    {
        $this->createPost(22, 'dv_notice');
        $GLOBALS['derma_vault_test_can_manage_options'] = false;

        try {
            $this->fields->save(22, 'valid-nonce', ['is_important' => '1']);
            self::fail('Unauthorized content save must be rejected.');
        } catch (\DermaVaultTestStop) {
        }

        self::assertSame('', get_post_meta(22, 'derma_is_important', true));
    }

    public function testNonDermaVaultPostSaveIsANoOp(): void
    {
        $this->createPost(25, 'post');
        $GLOBALS['derma_vault_test_can_manage_options'] = false;

        $this->fields->savePost(25);

        self::assertSame([], $GLOBALS['derma_vault_test_post_meta']);
    }

    public function testProgrammaticProtectedPostSaveWithoutTheFormPayloadIsANoOp(): void
    {
        $this->createPost(27, 'dv_notice');
        $_POST = [];
        $GLOBALS['derma_vault_test_nonce_valid'] = false;

        $this->fields->savePost(27);

        self::assertSame([], $GLOBALS['derma_vault_test_post_meta']);
    }

    public function testInvalidAdminFieldsAreReportedWithoutAbortingThePostSaveRequest(): void
    {
        $this->createPost(28, 'dv_video');
        $_POST = [
            '_derma_vault_nonce' => 'valid-nonce',
            'derma_vault' => ['vimeo_id' => 'not-a-vimeo-id'],
        ];

        $this->fields->savePost(28);

        self::assertSame('invalid-content-fields', $GLOBALS['derma_vault_test_settings_errors'][0]['code']);
        self::assertSame('', get_post_meta(28, 'derma_vimeo_id', true));
    }

    public function testStoresMaterialControlsForAuthorizedEditor(): void
    {
        $this->createPost(23, 'dv_material');

        $this->fields->save(23, 'valid-nonce', [
            'object_key' => 'materials/00000000-0000-4000-8000-000000000001',
            'mime_type' => 'application/pdf',
            'download_allowed' => '1',
            'visible_until' => '2026-09-04 18:00:00',
        ]);

        self::assertSame('materials/00000000-0000-4000-8000-000000000001', get_post_meta(23, 'derma_object_key', true));
        self::assertSame('application/pdf', get_post_meta(23, 'derma_mime_type', true));
        self::assertSame('1', get_post_meta(23, 'derma_download_allowed', true));
    }

    public function testRejectsUuidV1MaterialObjectKey(): void
    {
        $this->createPost(26, 'dv_material');

        $this->expectException(\InvalidArgumentException::class);
        $this->fields->save(26, 'valid-nonce', [
            'object_key' => 'materials/00000000-0000-1000-8000-000000000001',
        ]);
    }

    public function testSearchAddsKoreanRelevantMetadataAndExcludesUnapprovedMembers(): void
    {
        $this->createPost(24, 'dv_material');
        $GLOBALS['derma_vault_test_terms'][24]['dv_material_product'] = ['리쥬란'];
        $GLOBALS['derma_vault_test_terms'][24]['dv_material_type'] = ['시술 가이드'];
        update_post_meta(24, 'derma_presenter', '김의사');
        $search = new RelevanssiIntegration(
            new AccessPolicy(static fn (int $userId): string => 'pending'),
            new PublicationPolicy(),
        );

        $indexed = $search->addProtectedMetadata('제목 본문', (object) ['ID' => 24]);
        $hits = $search->filterHits([[ (object) ['ID' => 24, 'post_status' => 'publish'] ]]);

        self::assertSame('제목 본문 김의사 리쥬란 시술 가이드', $indexed);
        self::assertSame([], $hits[0]);
    }

    /** @param array<string, string> $post */
    private function createPost(int $postId, string $postType): void
    {
        $GLOBALS['derma_vault_test_posts'][$postId] = ['post_type' => $postType];
    }
}
