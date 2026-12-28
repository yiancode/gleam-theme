<?php

declare(strict_types=1);

namespace Doip\Theme\Support;

use Doip\Theme\PostType\Moment;
use WP_Post;
use WP_Query;

/**
 * Pinned posts use WordPress sticky posts. Pinned moments use post meta so
 * they don't have to share the sticky option with articles.
 */
final class Pin
{
    public const MOMENT_META = '_doip_pinned';

    public static function register(): void
    {
        add_action('init', [self::class, 'migrateMomentsFromSticky'], 30);
        register_post_meta(Moment::SLUG, self::MOMENT_META, [
            'type'              => 'string',
            'single'            => true,
            'default'           => '0',
            'show_in_rest'      => true,
            'sanitize_callback' => static fn (mixed $value): string => ((string) $value === '1') ? '1' : '0',
            'auth_callback'     => static fn (): bool => current_user_can('edit_posts'),
        ]);
    }

    public static function migrateMomentsFromSticky(): void
    {
        if (get_option('doip_moment_pin_migrated') === '1') {
            return;
        }
        $sticky = get_option('sticky_posts', []);
        if (! is_array($sticky)) {
            update_option('doip_moment_pin_migrated', '1');

            return;
        }
        $keep = [];
        foreach ($sticky as $raw) {
            $id = (int) $raw;
            if ($id <= 0) {
                continue;
            }
            if (get_post_type($id) === Moment::SLUG) {
                update_post_meta($id, self::MOMENT_META, '1');
                if ((string) get_post_meta($id, self::MOMENT_META, true) !== '1') {
                    // Do not drop the old sticky list or mark an incomplete migration done.
                    return;
                }
                continue;
            }
            $keep[] = $id;
        }
        if ($keep !== $sticky && ! update_option('sticky_posts', $keep)) {
            return;
        }
        update_option('doip_moment_pin_migrated', '1');
    }

    public static function isPinned(int $postId): bool
    {
        $type = get_post_type($postId);
        if ($type === Moment::SLUG) {
            return self::isPinnedMoment($postId);
        }
        if ($type === 'post') {
            return is_sticky($postId);
        }

        return false;
    }

    public static function isPinnedMoment(int $postId): bool
    {
        $meta = get_post_meta($postId, self::MOMENT_META, true);
        if ($meta === '1' || $meta === 1) {
            return true;
        }

        return is_sticky($postId);
    }

    /**
     * How a page is split between the pinned prefix and the normal list.
     *
     * @return array{pinnedOffset: int, pinnedTake: int, normalOffset: int, normalTake: int}
     */
    public static function window(int $pinnedCount, int $page, int $perPage): array
    {
        $page = max(1, $page);
        $perPage = max(1, $perPage);
        $pinnedCount = max(0, $pinnedCount);
        $offset = ($page - 1) * $perPage;
        if ($offset < $pinnedCount) {
            $pinnedTake = min($perPage, $pinnedCount - $offset);

            return [
                'pinnedOffset' => $offset,
                'pinnedTake'   => $pinnedTake,
                'normalOffset' => 0,
                'normalTake'   => $perPage - $pinnedTake,
            ];
        }

        return [
            'pinnedOffset' => 0,
            'pinnedTake'   => 0,
            'normalOffset' => $offset - $pinnedCount,
            'normalTake'   => $perPage,
        ];
    }

    /**
     * @return array{posts: array<int, WP_Post>, total: int, hasMore: bool}
     */
    public static function moments(int $page, int $perPage, string $topic = ''): array
    {
        $base = [
            'post_type'           => Moment::SLUG,
            'post_status'         => 'publish',
            // Same-second posts must keep their order across page boundaries.
            'orderby'             => ['date' => 'DESC', 'ID' => 'DESC'],
            'ignore_sticky_posts' => true,
            'no_found_rows'       => true,
        ];
        if ($topic !== '') {
            $base['tax_query'][] = [
                'taxonomy' => 'moment_topic',
                'field'    => 'slug',
                'terms'    => [$topic],
            ];
        }
        $allowed = Options::termIds('moment');
        if ($allowed !== []) {
            $base['tax_query'][] = [
                'taxonomy' => 'moment_topic', 'terms' => $allowed, 'include_children' => false,
            ];
        }

        return self::assemble($base, self::momentPinnedIds($base), $page, $perPage);
    }

    /**
     * @return array{posts: array<int, WP_Post>, total: int, hasMore: bool}
     */
    public static function posts(int $page, int $perPage): array
    {
        $base = [
            'post_type'           => 'post',
            'post_status'         => 'publish',
            'orderby'             => 'date',
            'order'               => 'DESC',
            'ignore_sticky_posts' => true,
            'no_found_rows'       => true,
        ];

        $allowed = Options::termIds('post');
        $sticky = self::stickyPostIds();
        if ($allowed !== []) {
            $base['category__in'] = $allowed;
            $sticky = array_values(array_filter($sticky, static fn (int $id): bool => has_category($allowed, $id)));
        }
        return self::assemble($base, $sticky, $page, $perPage);
    }

    /**
     * @param array<string, mixed> $base
     * @return array<int, int>
     */
    private static function momentPinnedIds(array $base): array
    {
        $raw = get_posts(array_merge($base, [
            'fields'         => 'ids',
            'posts_per_page' => 50,
            'meta_key'       => self::MOMENT_META,
            'meta_value'     => '1',
        ]));

        return self::idsFrom($raw);
    }

    /**
     * @return array<int, int>
     */
    private static function stickyPostIds(): array
    {
        $sticky = get_option('sticky_posts', []);
        if (! is_array($sticky)) {
            return [];
        }
        $ids = [];
        foreach ($sticky as $raw) {
            $id = (int) $raw;
            if ($id > 0 && get_post_type($id) === 'post' && get_post_status($id) === 'publish') {
                $ids[] = $id;
            }
        }

        return $ids;
    }

    /**
     * @param array<string, mixed> $base
     * @param array<int, int> $pinnedIds
     * @return array{posts: array<int, WP_Post>, total: int, hasMore: bool}
     */
    private static function assemble(array $base, array $pinnedIds, int $page, int $perPage): array
    {
        $perPage = max(1, $perPage);
        $page = max(1, $page);
        $window = self::window(count($pinnedIds), $page, $perPage);
        $ids = array_slice($pinnedIds, $window['pinnedOffset'], $window['pinnedTake']);
        if ($window['normalTake'] > 0) {
            $args = array_merge($base, [
                'fields'         => 'ids',
                'posts_per_page' => $window['normalTake'],
                'offset'         => $window['normalOffset'],
            ]);
            if ($pinnedIds !== []) {
                $args['post__not_in'] = $pinnedIds;
            }
            $ids = array_merge($ids, self::idsFrom(get_posts($args)));
        }

        $countArgs = array_merge($base, [
            'fields'         => 'ids',
            'posts_per_page' => 1,
            'no_found_rows'  => false,
        ]);
        if ($pinnedIds !== []) {
            $countArgs['post__not_in'] = $pinnedIds;
        }
        $count = new WP_Query($countArgs);
        $total = (int) $count->found_posts + count($pinnedIds);
        wp_reset_postdata();

        $posts = [];
        foreach ($ids as $id) {
            $post = get_post($id);
            if ($post instanceof WP_Post && $post->post_status === 'publish') {
                $posts[] = $post;
            }
        }

        return [
            'posts'   => $posts,
            'total'   => $total,
            'hasMore' => ($page * $perPage) < $total,
        ];
    }

    /**
     * @param mixed $raw
     * @return array<int, int>
     */
    private static function idsFrom(mixed $raw): array
    {
        if (! is_array($raw)) {
            return [];
        }
        $ids = [];
        foreach ($raw as $id) {
            if (is_int($id) || (is_string($id) && ctype_digit($id))) {
                $ids[] = (int) $id;
            }
        }

        return $ids;
    }
}
