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

        $min = max(1, (int) Options::get('moment.min_length', 6));
        $max = max(20, (int) Options::get('moment.max_length', 2000));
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

        $finalTitle = $title !== ''
            ? mb_substr(wp_strip_all_tags($title), 0, 80)
            : mb_substr(wp_strip_all_tags($content), 0, 60);

        $insertResult = wp_insert_post([
            'post_type'    => Moment::SLUG,
            'post_status'  => 'publish',
            'post_content' => wp_kses_post($content),
            'post_title'   => $finalTitle,
            'post_author'  => get_current_user_id(),
        ], true);

        if (is_wp_error($insertResult)) {
            wp_send_json_error(['message' => $insertResult->get_error_message()], 500);
        }
        $postId = (int) $insertResult;
        if ($postId <= 0) {
            wp_send_json_error(['message' => __('发布失败', 'doip')], 500);
        }

        update_post_meta($postId, Moment::META_FORMAT, $format);

        if ($format === 'image') {
            $cleanGallery = Moment::sanitizeGallery($gallery);
            if ($cleanGallery === []) {
                $format = 'text';
                update_post_meta($postId, Moment::META_FORMAT, 'text');
            } else {
                update_post_meta($postId, Moment::META_GALLERY, $cleanGallery);
                foreach ($cleanGallery as $item) {
                    if (isset($item['src']) && is_string($item['src'])) {
                        $attachId = (int) attachment_url_to_postid($item['src']);
                        if ($attachId > 0) {
                            wp_update_post([
                                'ID'          => $attachId,
                                'post_parent' => $postId,
                            ]);
                        }
                    }
                }
            }
        }

        if (in_array($format, ['video', 'audio', 'card'], true)) {
            $parsed = Embed::parse($format, $embed);
            if ($parsed === null) {
                // No usable media URL — degrade to a plain text moment so the
                // card doesn't render an empty media slot.
                $format = 'text';
                update_post_meta($postId, Moment::META_FORMAT, 'text');
            } else {
                $metaKey = match ($format) {
                    'video' => Moment::META_VIDEO,
                    'audio' => Moment::META_AUDIO,
                    default => Moment::META_CARD,
                };
                update_post_meta($postId, $metaKey, $parsed);
            }
        }

        if ($location !== '') {
            update_post_meta($postId, Moment::META_LOCATION, sanitize_text_field($location));
        }

        if ($topic !== '') {
            $term = get_term_by('slug', $topic, MomentTopic::SLUG);
            if ($term instanceof WP_Term) {
                wp_set_object_terms($postId, [$term->term_id], MomentTopic::SLUG, false);
            }
        }

        wp_send_json_success([
            'id'   => $postId,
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
