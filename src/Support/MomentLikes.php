<?php

declare(strict_types=1);

namespace Doip\Theme\Support;

use Doip\Theme\PostType\Moment;
use RuntimeException;
use Throwable;

final class MomentLikes
{
    public const USERS = '_doip_liked_users';

    /**
     * Serialize all toggles on the post itself. On the first like neither
     * metadata row exists, so locking just those rows can lose an update.
     *
     * @return array{liked:bool,count:int}
     */
    public static function toggle(int $postId, int $userId): array
    {
        global $wpdb;

        if ($userId < 1 || $postId < 1 || $wpdb->query('START TRANSACTION') === false) {
            throw new RuntimeException('Cannot start like transaction');
        }

        try {
            $where = $wpdb->prepare(
                'ID = %d AND post_type = %s AND post_status = %s',
                $postId,
                Moment::SLUG,
                'publish'
            );
            // The WordPress SQLite drop-in has no FOR UPDATE. A no-op
            // write acquires its writer lock before reading the counters.
            $sqlite = defined('SQLITE_DB_DROPIN_VERSION') || (defined('DB_ENGINE') && DB_ENGINE === 'sqlite');
            if ($sqlite && $wpdb->query("UPDATE {$wpdb->posts} SET ID = ID WHERE {$where}") === false) {
                throw new RuntimeException('Cannot acquire writer lock');
            }
            $lock = $sqlite ? '' : ' FOR UPDATE';
            if ((int) $wpdb->get_var("SELECT ID FROM {$wpdb->posts} WHERE {$where}{$lock}") !== $postId) {
                throw new RuntimeException('Moment unavailable');
            }

            // A page render or a persistent cache can have primed old values.
            // Read the pair after locking and write only these two field keys.
            $rows = $wpdb->get_results($wpdb->prepare(
                "SELECT meta_id, meta_key, meta_value FROM {$wpdb->postmeta} WHERE post_id = %d AND meta_key IN (%s, %s)",
                $postId,
                self::USERS,
                Moment::META_LIKES
            ));
            if (! is_array($rows) || $wpdb->last_error !== '') {
                throw new RuntimeException('Cannot read likes');
            }
            $meta = [];
            foreach ($rows as $row) {
                if (isset($meta[$row->meta_key])) {
                    throw new RuntimeException('Duplicate like metadata');
                }
                $meta[$row->meta_key] = $row;
            }

            $ids = isset($meta[self::USERS]) ? maybe_unserialize($meta[self::USERS]->meta_value) : [];
            if (! is_array($ids)) {
                throw new RuntimeException('Invalid like metadata');
            }
            $users = array_values(array_unique(array_map('intval', $ids)));
            // Pix imports may contain a total but no historical user IDs.
            $imported = max(0, (int) ($meta[Moment::META_LIKES]->meta_value ?? 0) - count($users));
            $wasLiked = in_array($userId, $users, true);
            if ($wasLiked) {
                $users = array_values(array_diff($users, [$userId]));
            } else {
                $users[] = $userId;
            }
            $count = $imported + count($users);

            foreach ([self::USERS => maybe_serialize($users), Moment::META_LIKES => (string) $count] as $key => $value) {
                $saved = isset($meta[$key])
                    ? $wpdb->update($wpdb->postmeta, ['meta_value' => $value], ['meta_id' => (int) $meta[$key]->meta_id])
                    : $wpdb->insert($wpdb->postmeta, ['post_id' => $postId, 'meta_key' => $key, 'meta_value' => $value]);
                if ($saved !== 1) {
                    throw new RuntimeException('Cannot store like metadata');
                }
            }
            if ($wpdb->query('COMMIT') === false) {
                throw new RuntimeException('Cannot commit likes');
            }
        } catch (Throwable $e) {
            $wpdb->query('ROLLBACK');
            throw $e;
        }
        wp_cache_delete($postId, 'post_meta');
        return ['liked' => ! $wasLiked, 'count' => $count];
    }
}
