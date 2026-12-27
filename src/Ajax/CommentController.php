<?php

declare(strict_types=1);

namespace Doip\Theme\Ajax;

use Doip\Theme\Support\Inbox;
use Doip\Theme\Support\Options;
use Doip\Theme\Support\View;
use WP_Comment;
use WP_Error;

final class CommentController extends BaseController
{
    public const ACTION_SUBMIT    = 'doip_comment_submit';
    public const ACTION_CHALLENGE = 'doip_robot_challenge';
    public const ACTION_LIST      = 'doip_comment_list';

    /**
     * How many top-level comments make up one page. Mirrors WordPress'
     * `comments_per_page` reading setting, falling back to a sane default.
     */
    public static function perPage(): int
    {
        $configured = (int) get_option('comments_per_page', 0);
        return $configured > 0 ? $configured : 10;
    }

    /**
     * Paginated comment loader. comments.php renders page 1 (newest first);
     * this serves page 2+ — i.e. progressively older approved comments —
     * appended to the end of the list by the frontend.
     */
    public static function list(): void
    {
        self::authorizeRequest(self::ACTION_LIST);

        $pid  = self::postInt('post_id');
        $page = max(1, self::postInt('page', 1));
        if (! Inbox::isPublicThread($pid)) {
            wp_send_json_error(['message' => __('文章不存在', 'doip')], 404);
        }

        wp_send_json_success(self::pageData($pid, $page));
    }

    public static function requiresLogin(): bool
    {
        return get_option('comment_registration') || Options::get('comment.require_login', false);
    }

    public static function isClosed(int $postId): bool
    {
        return Options::get('comment.disable_comments', false) || ! comments_open($postId);
    }

    /** @return array{items:list<string>,page:int,total:int,hasMore:bool} */
    public static function pageData(int $pid, int $page): array
    {
        $per = self::perPage();
        $base = ['post_id' => $pid, 'status' => 'approve', 'orderby' => 'comment_ID', 'order' => 'DESC'];
        $roots = get_comments($base + ['parent' => 0, 'offset' => ($page - 1) * $per, 'number' => $per + 1]);
        $roots = is_array($roots) ? array_filter($roots, static fn ($root): bool => $root instanceof WP_Comment) : [];
        $hasMore = count($roots) > $per;
        $roots = array_slice($roots, 0, $per);

        // One query per depth, independent of the number of siblings.
        $children = [];
        $parents = array_map('intval', array_column($roots, 'comment_ID'));
        while ($parents !== []) {
            $batch = get_comments($base + ['parent__in' => $parents, 'number' => 0]);
            $parents = [];
            foreach (is_array($batch) ? $batch : [] as $child) {
                if (! $child instanceof WP_Comment) {
                    continue;
                }
                $children[(int) $child->comment_parent][] = $child;
                $parents[] = (int) $child->comment_ID;
            }
        }
        $items = [];
        $stack = array_reverse($roots);
        while ($stack !== []) {
            $comment = array_pop($stack);
            $items[] = View::render('parts/comment-item', ['comment' => $comment]);
            foreach (array_reverse($children[(int) $comment->comment_ID] ?? []) as $reply) {
                $stack[] = $reply;
            }
        }
        return ['items' => $items, 'page' => $page, 'hasMore' => $hasMore, 'total' => (int) get_comments_number($pid)];
    }

    public static function submit(): void
    {
        self::authorizeRequest(self::ACTION_SUBMIT);

        $pid = self::postInt('post_id');
        if (! Inbox::isPublicThread($pid)) {
            wp_send_json_error(['message' => __('文章不存在', 'doip')], 404);
        }

        if (self::isClosed($pid)) {
            wp_send_json_error(['message' => __('评论已关闭', 'doip')], 403);
        }
        $parent = self::postInt('parent');
        if ($parent !== 0) {
            $target = get_comment($parent);
            if (! $target instanceof WP_Comment || (int) $target->comment_post_ID !== $pid || $target->comment_approved !== '1') {
                wp_send_json_error(['message' => __('回复目标不可用', 'doip')], 422);
            }
        }
        if (self::requiresLogin()) {
            self::requireLogin();
        }

        $content = self::postString('content');
        if (mb_strlen($content) < 1) {
            wp_send_json_error(['message' => __('请输入评论内容', 'doip')], 422);
        }

        if (! is_user_logged_in() && Options::get('comment.robot_check', true)) {
            $answer = self::postInt('robot_answer');
            $token  = self::postString('robot_token');
            if (! wp_verify_nonce($token, 'doip_robot_' . $answer)) {
                wp_send_json_error(['message' => __('验证失败，请重试', 'doip')], 422);
            }
        }

        $commentData = [
            'comment_post_ID'   => $pid,
            'comment_content'   => $content,
            'comment_parent'    => $parent,
            'comment_type'      => 'comment',
            'comment_author_IP' => self::clientIp(),
            'comment_agent'     => self::userAgent(),
        ];

        if (is_user_logged_in()) {
            $user = wp_get_current_user();
            $commentData['user_id']              = $user->ID;
            $commentData['comment_author']       = $user->display_name;
            $commentData['comment_author_email'] = $user->user_email;
            $commentData['comment_author_url']   = $user->user_url;
        } else {
            $author = self::postString('author');
            $email  = self::postString('email');
            $url    = self::postString('url');
            if ($author === '' || $email === '' || ! is_email($email)) {
                wp_send_json_error(['message' => __('昵称和邮箱必填', 'doip')], 422);
            }
            $commentData['comment_author']       = sanitize_text_field($author);
            $commentData['comment_author_email'] = sanitize_email($email);
            $commentData['comment_author_url']   = $url !== '' ? esc_url_raw($url) : '';
        }

        $result = wp_new_comment($commentData, true);
        if ($result instanceof WP_Error) {
            wp_send_json_error(['message' => $result->get_error_message()], 400);
        }

        $commentId = (int) $result;
        $comment = get_comment($commentId);
        if (! $comment instanceof WP_Comment) {
            wp_send_json_error(['message' => __('评论发布失败', 'doip')], 500);
        }

        $html = View::render('parts/comment-item', ['comment' => $comment]);
        $approved = $comment->comment_approved === '1';

        wp_send_json_success([
            'id'       => $commentId,
            'approved' => $approved,
            'total'    => (int) get_comments_number($pid),
            'html'     => $html,
            'message'  => $approved
                ? __('评论已发布', 'doip')
                : __('评论已提交，等待审核', 'doip'),
        ]);
    }

    public static function robotChallenge(): void
    {
        self::authorizeRequest(self::ACTION_CHALLENGE);
        $a = random_int(1, 9);
        $b = random_int(1, 9);
        wp_send_json_success([
            'a'     => $a,
            'b'     => $b,
            'token' => wp_create_nonce('doip_robot_' . ($a + $b)),
        ]);
    }

    private static function clientIp(): string
    {
        $raw = $_SERVER['REMOTE_ADDR'] ?? '';
        if (! is_string($raw)) {
            return '';
        }
        $ip = preg_replace('/[^0-9a-f:.]/i', '', $raw) ?? '';
        return (string) $ip;
    }

    private static function userAgent(): string
    {
        $raw = $_SERVER['HTTP_USER_AGENT'] ?? '';
        if (! is_string($raw)) {
            return '';
        }
        return (string) substr($raw, 0, 254);
    }
}
