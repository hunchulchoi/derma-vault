<?php

declare(strict_types=1);

namespace DermaVault\Content;

use DateTimeImmutable;
use DermaVault\Storage\S3ObjectStorage;
use InvalidArgumentException;

final class AdminFields
{
    public const NONCE_ACTION = 'derma-vault-content-save';
    private bool $isSaving = false;

    public function __construct(private readonly ?AdminMaterialUpload $materialUpload = null)
    {
    }

    public function register(): void
    {
        add_action('save_post', [$this, 'savePost']);
        add_action('add_meta_boxes', [$this, 'registerMetaBoxes']);
        add_action('post_edit_form_tag', [$this, 'addMultipartEncoding']);
        add_action('admin_notices', static function (): void {
            settings_errors('derma-vault-content');
        });
    }

    public function registerMetaBoxes(): void
    {
        foreach (ContentTypes::PROTECTED_TYPES as $postType) {
            add_meta_box(
                'derma-vault-content-fields',
                'Derma Vault content settings',
                [$this, 'renderMetaBox'],
                $postType,
                'normal',
                'high',
            );
        }
    }

    public function renderMetaBox(\WP_Post $post): void
    {
        wp_nonce_field(self::NONCE_ACTION, '_derma_vault_nonce');
        $id = $post->ID;

        if (in_array($post->post_type, ['dv_video', 'dv_material'], true)) {
            echo '<p><label>Visible from <input type="datetime-local" name="derma_vault[visible_from]" value="'
                . esc_attr((string) get_post_meta($id, 'derma_visible_from', true)) . '"></label></p>';
            echo '<p><label>Visible until <input type="datetime-local" name="derma_vault[visible_until]" value="'
                . esc_attr((string) get_post_meta($id, 'derma_visible_until', true)) . '"></label></p>';
        }

        match ($post->post_type) {
            'dv_video' => $this->renderVideoFields($id),
            'dv_material' => $this->renderMaterialFields($id),
            'dv_seminar' => $this->renderSeminarFields($id),
            'dv_notice' => $this->renderNoticeFields($id),
        };
    }

    public function addMultipartEncoding(\WP_Post $post): void
    {
        if ($post->post_type === 'dv_material') {
            echo ' enctype="multipart/form-data"';
        }
    }

    public function savePost(int $postId): void
    {
        if (
            ! in_array(get_post_type($postId), ContentTypes::PROTECTED_TYPES, true)
            || $this->isSaving
            || (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE)
            || wp_is_post_autosave($postId)
            || ! isset($_POST['derma_vault'], $_POST['_derma_vault_nonce'])
            || ! is_array($_POST['derma_vault'])
        ) {
            return;
        }

        $this->isSaving = true;
        try {
            /** @var array<string, mixed> $fields */
            $fields = $_POST['derma_vault'];
            $nonce = (string) $_POST['_derma_vault_nonce'];
            try {
                $this->save($postId, $nonce, $fields);
                if (get_post_type($postId) === 'dv_material') {
                    $this->saveMaterialUpload($postId);
                }
            } catch (InvalidArgumentException $exception) {
                add_settings_error('derma-vault-content', 'invalid-content-fields', $exception->getMessage(), 'error');
            } catch (\Throwable) {
                add_settings_error(
                    'derma-vault-content',
                    'material-upload-failed',
                    'Unable to upload the material file. Existing material was kept.',
                    'error',
                );
            }
        } finally {
            $this->isSaving = false;
        }
    }

    /** @param array<string, mixed> $fields */
    public function save(int $postId, string $nonce, array $fields): void
    {
        if (! in_array(get_post_type($postId), ContentTypes::PROTECTED_TYPES, true) || wp_is_post_revision($postId)) {
            return;
        }

        $this->authorize($postId, $nonce);

        match (get_post_type($postId)) {
            'dv_video' => $this->saveVideo($postId, $fields),
            'dv_material' => $this->saveMaterial($postId, $fields),
            'dv_seminar' => $this->saveSeminar($postId, $fields),
            'dv_notice' => $this->saveNotice($postId, $fields),
            default => null,
        };
    }

    /** @param array<string, mixed> $fields */
    private function saveVideo(int $postId, array $fields): void
    {
        $vimeoId = $this->text($fields, 'vimeo_id');
        if ($vimeoId !== '' && preg_match('/^\d+$/', $vimeoId) !== 1) {
            throw new InvalidArgumentException('Vimeo ID must contain only digits.');
        }

        $this->store($postId, 'derma_vimeo_id', $vimeoId);
        $this->store($postId, 'derma_presenter', $this->text($fields, 'presenter'));
        $this->store($postId, 'derma_duration', $this->text($fields, 'duration'));
        $this->savePublicationPeriod($postId, $fields);
    }

    /** @param array<string, mixed> $fields */
    private function saveMaterial(int $postId, array $fields): void
    {
        if (array_key_exists('object_key', $fields)) {
            $objectKey = $this->text($fields, 'object_key');
            if ($objectKey !== '' && ! S3ObjectStorage::isMaterialKey($objectKey)) {
                throw new InvalidArgumentException('Material object key is invalid.');
            }
            $this->store($postId, 'derma_object_key', $objectKey);
        }

        if (array_key_exists('mime_type', $fields)) {
            $mimeType = strtolower($this->text($fields, 'mime_type'));
            if ($mimeType !== '' && preg_match('#^[a-z0-9.+-]+/[a-z0-9.+-]+$#', $mimeType) !== 1) {
                throw new InvalidArgumentException('Material MIME type is invalid.');
            }
            $this->store($postId, 'derma_mime_type', $mimeType);
        }

        $this->store($postId, 'derma_download_allowed', $this->checkbox($fields, 'download_allowed'));
        $this->savePublicationPeriod($postId, $fields);
    }

    /** @param array<string, mixed> $fields */
    private function saveSeminar(int $postId, array $fields): void
    {
        $this->store($postId, 'derma_seminar_starts_at', $this->date($fields, 'starts_at'));
        $this->store($postId, 'derma_seminar_ends_at', $this->date($fields, 'ends_at'));
        $this->store($postId, 'derma_seminar_location', $this->text($fields, 'location'));

        $url = $this->text($fields, 'registration_url');
        if ($url !== '' && (! filter_var($url, FILTER_VALIDATE_URL) || parse_url($url, PHP_URL_SCHEME) !== 'https')) {
            throw new InvalidArgumentException('Seminar registration URL must use HTTPS.');
        }
        $this->store($postId, 'derma_seminar_registration_url', $url);
    }

    /** @param array<string, mixed> $fields */
    private function saveNotice(int $postId, array $fields): void
    {
        $this->store($postId, 'derma_is_important', $this->checkbox($fields, 'is_important'));
    }

    private function renderVideoFields(int $postId): void
    {
        $this->textInput($postId, 'vimeo_id', 'Vimeo ID', 'derma_vimeo_id');
        $this->textInput($postId, 'presenter', 'Presenter', 'derma_presenter');
        $this->textInput($postId, 'duration', 'Duration', 'derma_duration');
    }

    private function renderMaterialFields(int $postId): void
    {
        echo '<p><label>Material file <input type="file" name="derma_vault_material_file" '
            . 'accept="application/pdf,image/jpeg,image/png"></label><br>'
            . '<span class="description">PDF, JPEG, or PNG; maximum 10 MB.</span></p>';
        $checked = get_post_meta($postId, 'derma_download_allowed', true) === '1' ? ' checked' : '';
        echo '<p><label><input type="checkbox" name="derma_vault[download_allowed]" value="1"' . $checked
            . '> Downloads allowed</label></p>';
    }

    private function renderSeminarFields(int $postId): void
    {
        $this->textInput($postId, 'starts_at', 'Starts at', 'derma_seminar_starts_at');
        $this->textInput($postId, 'ends_at', 'Ends at', 'derma_seminar_ends_at');
        $this->textInput($postId, 'location', 'Location', 'derma_seminar_location');
        $this->textInput($postId, 'registration_url', 'HTTPS registration URL', 'derma_seminar_registration_url');
    }

    private function renderNoticeFields(int $postId): void
    {
        $checked = get_post_meta($postId, 'derma_is_important', true) === '1' ? ' checked' : '';
        echo '<p><label><input type="checkbox" name="derma_vault[is_important]" value="1"' . $checked
            . '> Pin as important notice</label></p>';
    }

    private function textInput(int $postId, string $field, string $label, string $metaKey): void
    {
        echo '<p><label>' . esc_html($label) . ' <input type="text" name="derma_vault[' . esc_attr($field)
            . ']" value="' . esc_attr((string) get_post_meta($postId, $metaKey, true)) . '"></label></p>';
    }

    /** @param array<string, mixed> $fields */
    private function savePublicationPeriod(int $postId, array $fields): void
    {
        $this->store($postId, 'derma_visible_from', $this->date($fields, 'visible_from'));
        $this->store($postId, 'derma_visible_until', $this->date($fields, 'visible_until'));
    }

    /** @param array<string, mixed> $fields */
    private function text(array $fields, string $key): string
    {
        return sanitize_text_field((string) ($fields[$key] ?? ''));
    }

    /** @param array<string, mixed> $fields */
    private function checkbox(array $fields, string $key): string
    {
        return ($fields[$key] ?? '') === '1' ? '1' : '0';
    }

    /** @param array<string, mixed> $fields */
    private function date(array $fields, string $key): string
    {
        $value = $this->text($fields, $key);
        if ($value === '') {
            return '';
        }

        try {
            return (new DateTimeImmutable($value))->format('Y-m-d H:i:s');
        } catch (\Exception) {
            throw new InvalidArgumentException('Publication date is invalid.');
        }
    }

    private function store(int $postId, string $key, string $value): void
    {
        if ($value === '') {
            delete_post_meta($postId, $key);
            return;
        }

        update_post_meta($postId, $key, $value);
    }

    private function saveMaterialUpload(int $postId): void
    {
        $file = isset($_FILES['derma_vault_material_file']) && is_array($_FILES['derma_vault_material_file'])
            ? $_FILES['derma_vault_material_file']
            : [];
        $upload = $this->materialUpload ?? new AdminMaterialUpload(S3ObjectStorage::fromEnvironment());
        $uploaded = $upload->upload($file);
        if ($uploaded === null) {
            return;
        }

        $this->store($postId, 'derma_object_key', $uploaded['object_key']);
        $this->store($postId, 'derma_mime_type', $uploaded['mime_type']);
        $this->store($postId, 'derma_file_size_bytes', (string) $uploaded['size_bytes']);
    }

    private function authorize(int $postId, string $nonce): void
    {
        if (! current_user_can('edit_post', $postId) || ! wp_verify_nonce($nonce, self::NONCE_ACTION)) {
            wp_die('Unauthorized content action.');
        }
    }
}
