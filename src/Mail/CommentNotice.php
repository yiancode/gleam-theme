<?php

declare(strict_types=1);

namespace Doip\Theme\Mail;

use Doip\Theme\Support\Options;
use WP_Comment;

final class CommentNotice
{
    public static function register(): void
    {
        add_action('wp_insert_comment', [self::class, 'onInserted'], 10, 2);
    }

    public static function onInserted(int $commentId, object $comment): void
    {
        if (! $comment instanceof WP_Comment) {
            return;
        }
        if ($comment->comment_approved !== '1') {
            return;
        }
        if (! Options::get('comment.notify_reply', true)) {
            return;
        }

        $parentId = (int) $comment->comment_parent;
        if ($parentId > 0) {
            self::notifyReply($comment, $parentId);
        }

        $post = get_post((int) $comment->comment_post_ID);
        if ($post !== null && (string) $post->post_author !== '') {
            $author = get_userdata((int) $post->post_author);
            if ($author !== false && is_email((string) $author->user_email)) {
                self::notifyAuthor($comment, $author->user_email, (string) $post->post_title, (string) get_permalink($post));
            }
        }
    }

    private static function notifyReply(WP_Comment $comment, int $parentId): void
    {
        $parent = get_comment($parentId);
        if (! $parent instanceof WP_Comment) {
            return;
        }
        $to = (string) $parent->comment_author_email;
        if ($to === '' || ! is_email($to)) {
            return;
        }
        $title = (string) get_the_title((int) $comment->comment_post_ID);
        $link  = (string) get_comment_link($comment);
        $subject = sprintf(
            /* translators: %s post title */
            __('[%s] 您的评论有了新回复', 'doip'),
            (string) get_bloginfo('name')
        );
        $body = self::renderTemplate([
            'greeting'    => sprintf(__('Hi %s', 'doip'), (string) $parent->comment_author),
            'lead'        => sprintf(
                /* translators: %1$s author, %2$s title */
                __('%1$s 回复了您在《%2$s》下的评论：', 'doip'),
                (string) $comment->comment_author,
                $title
            ),
            'origin'      => (string) $parent->comment_content,
            'reply'       => (string) $comment->comment_content,
            'link'        => $link,
            'link_label'  => __('查看回复', 'doip'),
        ]);
        Mailer::send($to, $subject, $body);
    }

    private static function notifyAuthor(WP_Comment $comment, string $to, string $title, string $link): void
    {
        $subject = sprintf(
            /* translators: %s site name */
            __('[%s] 有新评论', 'doip'),
            (string) get_bloginfo('name')
        );
        $body = self::renderTemplate([
            'greeting'    => __('Hi there', 'doip'),
            'lead'        => sprintf(
                /* translators: %1$s author, %2$s title */
                __('%1$s 在《%2$s》下发表了评论：', 'doip'),
                (string) $comment->comment_author,
                $title
            ),
            'origin'      => '',
            'reply'       => (string) $comment->comment_content,
            'link'        => $link . '#comment-' . (int) $comment->comment_ID,
            'link_label'  => __('查看评论', 'doip'),
        ]);
        Mailer::send($to, $subject, $body);
    }

    /**
     * @param array{greeting: string, lead: string, origin: string, reply: string, link: string, link_label: string} $vars
     */
    private static function renderTemplate(array $vars): string
    {
        ob_start();
        ?>
        <div style="font-family:system-ui,'PingFang SC',sans-serif;max-width:560px;margin:0 auto;padding:24px;background:#f6f8f6;border-radius:12px;color:#1a2a20;">
            <p style="margin:0 0 12px;font-size:15px;"><?php echo esc_html($vars['greeting']); ?>,</p>
            <p style="margin:0 0 16px;font-size:14px;"><?php echo esc_html($vars['lead']); ?></p>
            <?php if ($vars['origin'] !== '') : ?>
                <blockquote style="margin:0 0 12px;padding:12px 14px;background:#eef4ec;border-radius:8px;color:#456;font-size:13px;">
                    <?php echo wp_kses_post(wpautop($vars['origin'])); ?>
                </blockquote>
            <?php endif; ?>
            <div style="padding:14px 16px;background:#fff;border-radius:8px;box-shadow:0 1px 2px rgba(0,0,0,0.04);font-size:14px;">
                <?php echo wp_kses_post(wpautop($vars['reply'])); ?>
            </div>
            <p style="margin:20px 0 0;">
                <a href="<?php echo esc_url($vars['link']); ?>" style="display:inline-block;padding:10px 18px;background:#16a34a;color:#fff;border-radius:999px;text-decoration:none;font-size:13px;">
                    <?php echo esc_html($vars['link_label']); ?>
                </a>
            </p>
        </div>
        <?php
        return (string) ob_get_clean();
    }
}
