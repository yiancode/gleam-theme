<?php

declare(strict_types=1);

namespace Doip\Theme\Support;

use WP_Comment;

/**
 * Message box backed by wp_comments. Read state lives in user meta:
 * `_doip_inbox_last_seen` (unix watermark) and `_doip_inbox_read_ids`.
 */
final class Inbox
{
    public const META_LAST_SEEN = '_doip_inbox_last_seen';

    public const META_READ_IDS = '_doip_inbox_read_ids';

    private const MENTION_LIMIT = 10;

    private const SITE_LIMIT = 8;

    /**
     * A comment is unread until the user marks it, or it is older than the
     * watermark left by an earlier "mark all".
     *
     * @param array<int, int> $readIds
     */
    public static function isUnread(int $createdGmt, int $commentId, int $lastSeen, array $readIds): bool
    {
        if ($commentId > 0 && in_array($commentId, $readIds, true)) {
            return false;
        }
        if ($lastSeen > 0 && $createdGmt > 0 && $createdGmt <= $lastSeen) {
            return false;
        }

        return true;
    }

    /**
     * @return array{loggedIn: bool, unread: int, items: array<int, array<string, mixed>>, site: array<int, array<string, mixed>>}
     */
    public static function payload(int $userId): array
    {
        $site = self::siteComments();
        if ($userId <= 0) {
            return [
                'loggedIn' => false,
                'unread'   => 0,
                'items'    => [],
                'site'     => $site,
            ];
        }

        $lastSeen = (int) get_user_meta($userId, self::META_LAST_SEEN, true);
        $readIds = self::readIds($userId);
        $mentions = self::mentions($userId, $lastSeen, $readIds);
        $unread = 0;
        foreach ($mentions as $item) {
            if (($item['unread'] ?? false) === true) {
                $unread++;
            }
        }

        return [
            'loggedIn' => true,
            'unread'   => $unread,
            'items'    => $mentions,
            'site'     => $site,
        ];
    }

    public static function isPublicThread(int $postId): bool
    {
        return $postId > 0 && is_post_publicly_viewable($postId) && ! post_password_required($postId);
    }

    public static function markRead(int $userId, int $commentId): void
    {
        if ($userId <= 0) {
            return;
        }
        if ($commentId <= 0) {
            update_user_meta($userId, self::META_LAST_SEEN, time());
            delete_user_meta($userId, self::META_READ_IDS);

            return;
        }
        $ids = self::readIds($userId);
        $ids[] = $commentId;
        $ids = array_values(array_unique($ids));
        if (count($ids) > 300) {
            $ids = array_slice($ids, -300);
        }
        update_user_meta($userId, self::META_READ_IDS, $ids);
    }

    /**
     * @return array<int, int>
     */
    public static function readIds(int $userId): array
    {
        $raw = get_user_meta($userId, self::META_READ_IDS, true);
        if (! is_array($raw)) {
            return [];
        }
        $ids = [];
        foreach ($raw as $id) {
            $id = (int) $id;
            if ($id > 0) {
                $ids[] = $id;
            }
        }

        return array_values(array_unique($ids));
    }

    /**
     * @param array<int, int> $readIds
     * @return array<int, array<string, mixed>>
     */
    private static function mentions(int $userId, int $lastSeen, array $readIds): array
    {
        $byId = [];

        $postIds = get_posts([
            'post_type'      => ['post', 'moment'],
            'post_status'    => 'publish',
            'author'         => $userId,
            'fields'         => 'ids',
            'posts_per_page' => 200,
            'no_found_rows'  => true,
        ]);
        $postIds = self::intList($postIds);
        if ($postIds !== []) {
            foreach (self::commentList([
                'post__in' => $postIds,
                'status'   => 'approve',
                'type'     => 'comment',
                'number'   => 20,
                'orderby'  => 'comment_date_gmt',
                'order'    => 'DESC',
            ]) as $comment) {
                if ((int) $comment->user_id === $userId) {
                    continue;
                }
                $byId[(int) $comment->comment_ID] = $comment;
            }
        }

        $mine = get_comments([
            'user_id' => $userId,
            'status'  => 'approve',
            'type'    => 'comment',
            'fields'  => 'ids',
            'number'  => 100,
        ]);
        $mine = self::intList($mine);
        if ($mine !== []) {
            foreach (self::commentList([
                'parent__in' => $mine,
                'status'     => 'approve',
                'type'       => 'comment',
                'number'     => 20,
                'orderby'    => 'comment_date_gmt',
                'order'      => 'DESC',
            ]) as $comment) {
                if ((int) $comment->user_id === $userId) {
                    continue;
                }
                $byId[(int) $comment->comment_ID] = $comment;
            }
        }

        $comments = array_values($byId);
        usort($comments, static function (WP_Comment $a, WP_Comment $b): int {
            return strcmp((string) $b->comment_date_gmt, (string) $a->comment_date_gmt);
        });
        $comments = array_slice($comments, 0, self::MENTION_LIMIT);

        $items = [];
        foreach ($comments as $comment) {
            $created = (int) strtotime((string) $comment->comment_date_gmt . ' UTC');
            $id = (int) $comment->comment_ID;
            $items[] = self::format($comment, self::isUnread($created, $id, $lastSeen, $readIds));
        }

        return $items;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function siteComments(): array
    {
        $items = [];
        foreach (self::commentList([
            'status'    => 'approve',
            'type'      => 'comment',
            'post_type' => ['post', 'moment'],
            'number'    => self::SITE_LIMIT,
            'orderby'   => 'comment_date_gmt',
            'order'     => 'DESC',
        ]) as $comment) {
            $items[] = self::format($comment, false);
        }

        return $items;
    }

    /**
     * @param array<string, mixed> $args
     * @return array<int, WP_Comment>
     */
    private static function commentList(array $args): array
    {
        $raw = get_comments($args);
        if (! is_array($raw)) {
            return [];
        }
        $out = [];
        foreach ($raw as $comment) {
            if ($comment instanceof WP_Comment && self::isPublicThread((int) $comment->comment_post_ID)) {
                $out[] = $comment;
            }
        }

        return $out;
    }

    /**
     * @return array<string, mixed>
     */
    private static function format(WP_Comment $comment, bool $unread): array
    {
        $postId = (int) $comment->comment_post_ID;
        $time = mysql2date('Y-m-d H:i', (string) $comment->comment_date);
        $avatar = get_avatar_url($comment, ['size' => 64]);
        $link = get_comment_link($comment);

        return [
            'id'        => (int) $comment->comment_ID,
            'postId'    => $postId,
            'author'    => (string) $comment->comment_author,
            'avatar'    => is_string($avatar) ? $avatar : '',
            'excerpt'   => wp_trim_words(wp_strip_all_tags((string) $comment->comment_content), 30, '…'),
            'postTitle' => (string) get_the_title($postId),
            'permalink' => is_string($link) ? $link : '',
            'time'      => is_string($time) ? $time : '',
            'unread'    => $unread,
        ];
    }

    /**
     * @param mixed $raw
     * @return array<int, int>
     */
    private static function intList(mixed $raw): array
    {
        if (! is_array($raw)) {
            return [];
        }
        $ids = [];
        foreach ($raw as $id) {
            if (is_int($id) || (is_string($id) && ctype_digit($id))) {
                $int = (int) $id;
                if ($int > 0) {
                    $ids[] = $int;
                }
            }
        }

        return $ids;
    }
}
