<?php

declare(strict_types=1);

namespace Doip\Theme\Ajax;

use Doip\Theme\PostType\Moment;
use Doip\Theme\PostType\MomentTopic;
use Doip\Theme\Support\Embed;
use Doip\Theme\Support\MomentLikes;
use Doip\Theme\Support\Options;
use Doip\Theme\Support\Pin;
use Doip\Theme\Support\View;
use Throwable;
use WP_Post;
use WP_Term;

final class MomentController extends BaseController
{
    public const ACTION_PUSH  = 'doip_moment_push';
    public const ACTION_LIST  = 'doip_moment_list';
    public const ACTION_LIKE  = 'doip_moment_like';
    public const ACTION_TRASH = 'doip_moment_trash';

    public const META_LIKED_USERS = MomentLikes::USERS;

    public static function push(): void
    {
        self::authorizeRequest(self::ACTION_PUSH);

        self::requireLogin();
        if (! current_user_can('publish_posts')) {
            wp_send_json_error(['message' => __('没有发布权限', 'doip')], 403);
        }

        // This endpoint supports public posts only. Never silently downgrade privacy.
        if (isset($_POST['private']) || isset($_POST['is_private']) || isset($_POST['isPrivate'])
            || (isset($_POST['post_status']) && $_POST['post_status'] !== 'publish')) {
            wp_send_json_error(['message' => __('前台仅支持公开发布，请在后台设置可见性。', 'doip')], 422);
        }

        $content  = self::postString('content');
        $format   = Moment::sanitizeFormat(self::postString('format', 'text'));
        $topic    = self::postString('topic');
        $gallery  = self::postArray('gallery');
        $location = self::postString('location');
        $title    = self::postString('title');
        $embed    = self::postString('embed');

        $limits = Moment::limits();
        $min = $limits['min'];
        $max = $limits['max'];
        $length = mb_strlen($content);
        if ($length < $min) {
            wp_send_json_error(
                ['message' => sprintf(
                    /* translators: %d min chars */
                    __('至少写 %d 个字', 'doip'),
                    $min
                )],
                422
            );
        }
        if ($length > $max) {
            wp_send_json_error(
                ['message' => sprintf(
                    /* translators: %d max chars */
                    __('不超过 %d 个字', 'doip'),
                    $max
                )],
                422
            );
        }

        if ($format !== strtolower(self::postString('format', 'text'))
            || ($format !== 'image' && $gallery !== [])
            || ($embed !== '' && ! in_array($format, ['audio', 'video', 'card'], true))) {
            wp_send_json_error(['message' => __('请确认发布类型和已选媒体一致。', 'doip')], 422);
        }
        $meta = [Moment::META_FORMAT => $format];
        if ($format === 'image') {
            $images = Moment::sanitizeGallery($gallery);
            foreach ($images as $image) {
                if (! preg_match('~^https?://[^/\s]+~i', (string) $image['src'])) {
                    wp_send_json_error(['message' => __('图片地址无效。', 'doip')], 422);
                }
            }
            if ($images === [] || count($images) !== count($gallery) || count($images) > $limits['gallery']) {
                wp_send_json_error(['message' => sprintf(__('请选择 1 至 %d 张有效图片。', 'doip'), $limits['gallery'])], 422);
            }
            $meta[Moment::META_GALLERY] = $images;
        }
        if (in_array($format, ['video', 'audio', 'card'], true)) {
            $parsed = Embed::parse($format, $embed);
            if ($parsed === null || empty($parsed['url'])) {
                wp_send_json_error(['message' => __('请填写有效的媒体链接，或切换到文字。', 'doip')], 422);
            }
            $meta[match ($format) {
                'video' => Moment::META_VIDEO,
                'audio' => Moment::META_AUDIO,
                default => Moment::META_CARD,
            }] = $parsed;
        }
        if ($location !== '') {
            $meta[Moment::META_LOCATION] = sanitize_text_field($location);
            $meta['_doip_location_public'] = self::postInt('show_location') === 1 ? '1' : '0';
        }
        $term = $topic === '' ? null : get_term_by('slug', $topic, MomentTopic::SLUG);
        if ($topic !== '' && ! $term instanceof WP_Term) {
            wp_send_json_error(['message' => __('话题不存在，请重新选择。', 'doip')], 422);
        }
        // The form reader already unslashed these values. WordPress unslashes
        // post fields and meta_input again on insert.
        $insertResult = wp_insert_post([
            'post_type'    => Moment::SLUG,
            'post_status'  => 'publish',
            'post_content' => wp_slash(wp_kses_post($content)),
            'post_title'   => wp_slash(mb_substr(wp_strip_all_tags($title !== '' ? $title : $content), 0, $title !== '' ? 80 : 60)),
            'post_author'  => get_current_user_id(),
            'meta_input'   => wp_slash($meta),
        ], true);
        if (is_wp_error($insertResult)) {
            wp_send_json_error(['message' => $insertResult->get_error_message()], 500);
        }
        $postId = (int) $insertResult;
        if ($postId <= 0) {
            wp_send_json_error(['message' => __('发布失败', 'doip')], 500);
        }
        if ($term instanceof WP_Term) {
            $assigned = wp_set_object_terms($postId, [$term->term_id], MomentTopic::SLUG, false);
            if (is_wp_error($assigned)) {
                wp_update_post(['ID' => $postId, 'post_status' => 'draft']);
                wp_send_json_error(['message' => __('话题保存失败，请在后台检查草稿。', 'doip')], 500);
            }
        }

        // A URL or media-library selection alone must never move an attachment.
        foreach ($gallery as $item) {
            if (! is_array($item) || ! is_numeric($item['uploadId'] ?? null)) {
                continue;
            }
            $attachmentId = (int) $item['uploadId'];
            $attachment = get_post($attachmentId);
            if ($attachment instanceof WP_Post && $attachment->post_type === 'attachment'
                && (int) $attachment->post_parent === 0 && (int) $attachment->post_author === get_current_user_id()
                && current_user_can('edit_post', $attachmentId)
                && get_post_meta($attachmentId, '_doip_pending_upload', true) === '1'
                && wp_get_attachment_url($attachmentId) === ($item['src'] ?? '')) {
                if (wp_update_post(['ID' => $attachmentId, 'post_parent' => $postId])) {
                    delete_post_meta($attachmentId, '_doip_pending_upload');
                }
            }
        }
        $allowed = Options::termIds('moment');
        wp_send_json_success([
            'id'   => $postId,
            'inFeed' => $allowed === [] || ($term instanceof WP_Term && in_array($term->term_id, $allowed, true)),
            'topic' => $term instanceof WP_Term ? $term->slug : '',
            'html' => self::renderCard($postId),
        ]);
    }

    public static function list(): void
    {
        self::authorizeRequest(self::ACTION_LIST);

        $page  = max(1, self::postInt('page', 1));
        $topic = self::postString('topic');
        $per   = max(1, (int) Options::get('moment.page_size', 10));
        $result = Pin::moments($page, $per, $topic);
        $items = [];
        foreach ($result['posts'] as $post) {
            $items[] = self::renderCard((int) $post->ID);
        }

        wp_send_json_success([
            'items'   => $items,
            'page'    => $page,
            'hasMore' => $result['hasMore'],
            'total'   => $result['total'],
        ]);
    }

    public static function like(): void
    {
        self::authorizeRequest(self::ACTION_LIKE);
        self::requireLogin();

        $pid = self::postInt('pid');
        if ($pid <= 0 || get_post_type($pid) !== Moment::SLUG) {
            wp_send_json_error(['message' => __('动态不存在', 'doip')], 404);
        }

        if (! \Doip\Theme\Support\Inbox::isPublicThread($pid)) {
            wp_send_json_error(['message' => __('动态不存在', 'doip')], 404);
        }

        $userId = get_current_user_id();
        try {
            $outcome = MomentLikes::toggle($pid, $userId);
        } catch (Throwable $e) {
            wp_send_json_error(['message' => __('点赞未能保存，请刷新页面后重试。', 'doip')], 503);
        }

        wp_send_json_success([
            'pid'   => $pid,
            'liked' => $outcome['liked'],
            'count' => $outcome['count'],
        ]);
    }

    public static function trash(): void
    {
        self::authorizeRequest(self::ACTION_TRASH);
        self::requireLogin();

        $pid = self::postInt('pid');
        if ($pid <= 0 || get_post_type($pid) !== Moment::SLUG) {
            wp_send_json_error(['message' => __('动态不存在', 'doip')], 404);
        }
        if (! current_user_can('delete_post', $pid)) {
            wp_send_json_error(['message' => __('没有删除权限', 'doip')], 403);
        }
        wp_trash_post($pid);
        wp_send_json_success(['pid' => $pid]);
    }

    /**
     * Render a moment card HTML fragment. Swaps $GLOBALS['post'] inside a
     * try/finally so the loop context is always restored, even on exceptions
     * bubbling out of template rendering.
     */
    private static function renderCard(int $postId): string
    {
        $target = get_post($postId);
        if (! $target instanceof WP_Post) {
            return '';
        }

        $original = $GLOBALS['post'] ?? null;
        $GLOBALS['post'] = $target;
        setup_postdata($target);

        try {
            return (string) View::render('parts/moment-card', ['post_id' => $postId]);
        } finally {
            if ($original instanceof WP_Post) {
                $GLOBALS['post'] = $original;
                setup_postdata($original);
            } else {
                unset($GLOBALS['post']);
                wp_reset_postdata();
            }
        }
    }
}
