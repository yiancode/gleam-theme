<?php

declare(strict_types=1);

namespace Doip\Theme\Integration;

use Doip\Theme\Support\Options;
use WP_Comment;

final class ServerChan
{
    private const ENDPOINT = 'https://sctapi.ftqq.com/%s.send';

    public static function register(): void
    {
        add_action('wp_insert_comment', [self::class, 'onComment'], 20, 2);
    }

    public static function onComment(int $commentId, object $comment): void
    {
        if (! $comment instanceof WP_Comment) {
            return;
        }
        if ($comment->comment_approved !== '1') {
            return;
        }
        if (! Options::get('comment.serverchan_enabled', true)) {
            return;
        }
        $key = trim((string) Options::get('comment.serverchan_key', ''));
        if ($key === '' || preg_match('/^[A-Za-z0-9]+$/', $key) !== 1) {
            return;
        }

        $title = sprintf(
            /* translators: %s site name */
            __('[%s] 收到新评论', 'doip'),
            (string) get_bloginfo('name')
        );
        $desp = sprintf(
            "**%s** 在 《%s》 下留言：\n\n> %s\n\n[查看链接](%s)",
            (string) $comment->comment_author,
            (string) get_the_title((int) $comment->comment_post_ID),
            (string) $comment->comment_content,
            (string) get_comment_link($comment)
        );

        wp_remote_post(sprintf(self::ENDPOINT, rawurlencode($key)), [
            'body'     => [
                'title' => $title,
                'desp'  => $desp,
            ],
            'timeout'  => 4,
            'blocking' => false,
        ]);
    }
}
