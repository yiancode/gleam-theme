<?php

declare(strict_types=1);

namespace Doip\Theme\Ajax;

use Doip\Theme\Support\Options;

final class UploadController extends BaseController
{
    public const ACTION = 'doip_upload_image';

    /** @var array<string, string> */
    private const ALLOWED_MIMES = [
        'jpg|jpeg|jpe' => 'image/jpeg',
        'png'          => 'image/png',
        'gif'          => 'image/gif',
        'webp'         => 'image/webp',
        'avif'         => 'image/avif',
    ];

    public static function image(): void
    {
        self::authorizeRequest(self::ACTION);
        self::requireLogin();

        if (! current_user_can('upload_files')) {
            wp_send_json_error(['message' => __('没有上传权限', 'doip')], 403);
        }

        if (empty($_FILES['file']) || ! is_array($_FILES['file'])) {
            wp_send_json_error(['message' => __('未收到文件', 'doip')], 400);
        }

        $file = $_FILES['file'];
        if (! is_string($file['name'] ?? null) || ! is_string($file['tmp_name'] ?? null)) {
            wp_send_json_error(['message' => __('文件格式错误', 'doip')], 400);
        }

        $maxBytes = max(1, (int) Options::get('moment.max_upload_mb', 5)) * 1024 * 1024;
        $fileSize = (int) ($file['size'] ?? 0);
        if ($fileSize > $maxBytes) {
            wp_send_json_error(
                ['message' => sprintf(
                    /* translators: %d max size in MB */
                    __('单张图片不可超过 %d MB', 'doip'),
                    (int) Options::get('moment.max_upload_mb', 5)
                )],
                413
            );
        }

        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';

        $overrides = [
            'test_form' => false,
            'mimes'     => self::ALLOWED_MIMES,
        ];

        /** @var array{file?: string, url?: string, type?: string, error?: string} $result */
        $result = wp_handle_upload($file, $overrides);
        if (isset($result['error']) && is_string($result['error'])) {
            wp_send_json_error(['message' => $result['error']], 400);
        }
        if (! isset($result['file'], $result['url'], $result['type'])) {
            wp_send_json_error(['message' => __('上传失败', 'doip')], 500);
        }

        $attachment = [
            'post_mime_type' => (string) $result['type'],
            'post_title'     => sanitize_file_name(pathinfo((string) $result['file'], PATHINFO_FILENAME)),
            'post_content'   => '',
            'post_status'    => 'inherit',
        ];
        $attachResult = wp_insert_attachment($attachment, (string) $result['file'], 0, true);
        if (is_wp_error($attachResult)) {
            @unlink((string) $result['file']);
            wp_send_json_error(['message' => $attachResult->get_error_message()], 500);
        }
        $attachmentId = (int) $attachResult;
        if ($attachmentId <= 0) {
            @unlink((string) $result['file']);
            wp_send_json_error(['message' => __('附件写入失败', 'doip')], 500);
        }

        update_post_meta($attachmentId, '_doip_pending_upload', '1');
        $metadata = wp_generate_attachment_metadata($attachmentId, (string) $result['file']);
        wp_update_attachment_metadata($attachmentId, $metadata);

        $full  = wp_get_attachment_image_src($attachmentId, 'full');
        $thumb = wp_get_attachment_image_src($attachmentId, 'doip-moment-thumb');

        wp_send_json_success([
            'id'    => $attachmentId,
            'src'   => is_array($full) ? (string) $full[0] : (string) $result['url'],
            'thumb' => is_array($thumb) ? (string) $thumb[0] : (string) $result['url'],
            'w'     => is_array($full) ? (int) $full[1] : 0,
            'h'     => is_array($full) ? (int) $full[2] : 0,
            'alt'   => (string) get_post_meta($attachmentId, '_wp_attachment_image_alt', true),
        ]);
    }
}
