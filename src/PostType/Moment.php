<?php

declare(strict_types=1);

namespace Doip\Theme\PostType;

use Doip\Theme\Support\Options;
use WP_Query;

final class Moment
{
    public const SLUG = 'moment';

    public const META_GALLERY  = '_doip_gallery';
    public const META_FORMAT   = '_doip_format';
    public const META_LIKES    = '_doip_likes';
    public const META_VIEWS    = '_doip_views';
    public const META_AUDIO    = '_doip_audio';
    public const META_VIDEO    = '_doip_video';
    public const META_CARD     = '_doip_card';
    public const META_LOCATION = '_doip_location';

    public const FORMATS = ['text', 'image', 'card', 'audio', 'video'];

    public static function register(): void
    {
        $labels = [
            'name'               => __('动态', 'doip'),
            'singular_name'      => __('动态', 'doip'),
            'menu_name'          => __('动态', 'doip'),
            'add_new'            => __('发一条动态', 'doip'),
            'add_new_item'       => __('发一条动态', 'doip'),
            'edit_item'          => __('编辑动态', 'doip'),
            'new_item'           => __('新动态', 'doip'),
            'view_item'          => __('查看动态', 'doip'),
            'search_items'       => __('搜索动态', 'doip'),
            'not_found'          => __('没有找到动态', 'doip'),
            'not_found_in_trash' => __('回收站里没有动态', 'doip'),
            'all_items'          => __('所有动态', 'doip'),
        ];

        register_post_type(self::SLUG, [
            'labels'        => $labels,
            'public'        => true,
            'show_in_rest'  => true,
            'menu_position' => 5,
            'menu_icon'     => 'dashicons-format-chat',
            'supports'      => ['title', 'editor', 'thumbnail', 'author', 'comments', 'custom-fields'],
            'has_archive'   => true,
            'rewrite'       => ['slug' => 'm', 'with_front' => false],
            'taxonomies'    => [MomentTopic::SLUG, 'post_tag'],
            'map_meta_cap'  => true,
        ]);

        // `name` stays 「动态」 for the admin list heading and menu fallback.
        // The public /m/ archive heading and document title read this filter.
        add_filter('post_type_archive_title', [self::class, 'filterArchiveTitle'], 10, 2);
        add_action('pre_get_posts', [self::class, 'filterArchiveQuery']);
    }

    /**
     * Visitor-facing name of the short-post archive.
     */
    public static function publicLabel(): string
    {
        return __('动态', 'doip');
    }

    public static function filterArchiveTitle(string $title, string $postType): string
    {
        if ($postType !== self::SLUG) {
            return $title;
        }

        return self::publicLabel();
    }

    /**
     * Keep /m/page/N in step with the moment page size the archive template pages on.
     */
    public static function filterArchiveQuery(WP_Query $query): void
    {
        if (is_admin() || ! $query->is_main_query() || ! $query->is_post_type_archive(self::SLUG)) {
            return;
        }

        $query->set('posts_per_page', max(1, (int) Options::get('moment.page_size', 10)));
    }

    public static function registerMeta(): void
    {
        $common = [
            'show_in_rest'  => true,
            'single'        => true,
            'auth_callback' => static fn (): bool => current_user_can('edit_posts'),
        ];

        register_post_meta(self::SLUG, self::META_GALLERY, array_merge($common, [
            'type'          => 'array',
            'show_in_rest'  => [
                'schema' => [
                    'type'  => 'array',
                    'items' => [
                        'type'       => 'object',
                        'properties' => [
                            'src'   => ['type' => 'string'],
                            'thumb' => ['type' => 'string'],
                            'alt'   => ['type' => 'string'],
                            'w'     => ['type' => 'integer'],
                            'h'     => ['type' => 'integer'],
                        ],
                    ],
                ],
            ],
            'sanitize_callback' => [self::class, 'sanitizeGallery'],
        ]));

        register_post_meta(self::SLUG, self::META_FORMAT, array_merge($common, [
            'type'              => 'string',
            'default'           => 'text',
            'sanitize_callback' => [self::class, 'sanitizeFormat'],
        ]));

        foreach ([self::META_LIKES, self::META_VIEWS] as $counter) {
            register_post_meta(self::SLUG, $counter, array_merge($common, [
                'type'              => 'integer',
                'default'           => 0,
                'sanitize_callback' => 'absint',
            ]));
        }

        // Rich-media payloads are small string maps ({provider, url, embed} for
        // audio/video; {url, title, desc, image} for card). Stored as arrays so
        // templates read structured data instead of re-parsing a blob.
        foreach ([self::META_AUDIO, self::META_VIDEO, self::META_CARD] as $structured) {
            register_post_meta(self::SLUG, $structured, array_merge($common, [
                'type'              => 'object',
                'show_in_rest'      => false,
                'sanitize_callback' => [self::class, 'sanitizeEmbed'],
            ]));
        }

        register_post_meta(self::SLUG, self::META_LOCATION, array_merge($common, [
            'type'              => 'string',
            'sanitize_callback' => 'sanitize_text_field',
        ]));

        // Private: the full list of user IDs who liked this moment. Kept out
        // of REST so the default `/wp-json/wp/v2/moment/{id}?_fields=meta`
        // surface never leaks who liked what.
        register_post_meta(self::SLUG, '_doip_liked_users', [
            'show_in_rest'  => false,
            'single'        => true,
            'type'          => 'array',
            'auth_callback' => '__return_false',
        ]);
    }

    /**
     * @param mixed $value
     * @return array<int, array<string, string|int>>
     */
    public static function sanitizeGallery(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }
        $out = [];
        foreach ($value as $item) {
            if (! is_array($item)) {
                continue;
            }
            $src   = isset($item['src']) && is_string($item['src']) ? esc_url_raw($item['src']) : '';
            if ($src === '') {
                continue;
            }
            $out[] = [
                'src'   => $src,
                'thumb' => isset($item['thumb']) && is_string($item['thumb']) ? esc_url_raw($item['thumb']) : $src,
                'alt'   => isset($item['alt']) && is_string($item['alt']) ? sanitize_text_field($item['alt']) : '',
                'w'     => isset($item['w']) ? (int) $item['w'] : 0,
                'h'     => isset($item['h']) ? (int) $item['h'] : 0,
            ];
        }
        return $out;
    }

    public static function sanitizeFormat(mixed $value): string
    {
        $value = is_string($value) ? strtolower($value) : 'text';
        return in_array($value, self::FORMATS, true) ? $value : 'text';
    }

    /**
     * Sanitize a rich-media embed map (audio / video / card). Keys are
     * whitelisted to the small set the parsers emit; URLs are escaped and free
     * text is stripped of tags.
     *
     * @param mixed $value
     * @return array<string, string>
     */
    public static function sanitizeEmbed(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }
        $urlKeys  = ['url', 'embed', 'image'];
        $textKeys = ['provider', 'title', 'desc'];
        $out = [];
        foreach ($urlKeys as $key) {
            if (isset($value[$key]) && is_string($value[$key]) && $value[$key] !== '') {
                // `embed` may be a protocol-relative iframe src (//host/...).
                $out[$key] = esc_url_raw($value[$key], ['http', 'https', '']);
            }
        }
        foreach ($textKeys as $key) {
            if (isset($value[$key]) && is_string($value[$key])) {
                $out[$key] = sanitize_text_field($value[$key]);
            }
        }
        return $out;
    }

    /**
     * Heal moment content against three messy real-world inputs we keep seeing
     * from migrated Pix data and copy-pasted snippets:
     *
     *   1. Half-broken `<img src="…" alt="…">` strings that ended up stored as
     *      text (full-width quotes, double-escaped, etc.) and now show their
     *      tag fragments to readers.
     *   2. Bare image URLs on their own line — heal these into proper images.
     *   3. URLs to images sitting inside otherwise plain text.
     *
     * Only registered for the `moment` post type so article content is left
     * untouched.
     */
    public static function healContent(string $content): string
    {
        if ($content === '') {
            return $content;
        }

        $imageExt = 'jpe?g|png|gif|webp|avif|bmp';

        // 1. Pull image URLs out of *broken* img-tag-shaped text. Match the
        //    `src=` URL even when surrounding quotes are full-width or the
        //    closing `>` survived as literal text. Replace the entire fragment
        //    so the trailing `" alt="…">` debris doesn't leak.
        $content = (string) preg_replace_callback(
            '#<\s*img\b[^>]*?src\s*=\s*["\'\x{201C}\x{201D}\x{FF02}]?(https?://[^\s"\'\x{201C}\x{201D}\x{FF02}<>]+\.(?:' . $imageExt . ')(?:\?[^\s"\'\x{201C}\x{201D}\x{FF02}<>]*)?)["\'\x{201C}\x{201D}\x{FF02}]?[^<]*?>#iu',
            static fn (array $m): string => sprintf(
                '<img src="%s" alt="" loading="lazy" />',
                esc_url($m[1])
            ),
            $content
        );

        // 2. Headless img debris: the opening `<img src="` was lost in
        //    migration, leaving a bare URL trailed by `" alt="…">` style
        //    leftovers. Match URL + the dangling attribute tail and rebuild a
        //    clean tag. Runs before rule 3 so the tail isn't mistaken for text.
        $content = (string) preg_replace_callback(
            '#(https?://[^\s"\'\x{201C}\x{201D}\x{FF02}<>]+\.(?:' . $imageExt . ')(?:\?[^\s"\'\x{201C}\x{201D}\x{FF02}<>]*)?)["\'\x{201C}\x{201D}\x{FF02}]\s*(?:alt\s*=\s*["\'\x{201C}\x{201D}\x{FF02}][^"\'\x{201C}\x{201D}\x{FF02}<>]*["\'\x{201C}\x{201D}\x{FF02}]\s*)?/?\s*>#iu',
            static fn (array $m): string => sprintf(
                '<img src="%s" alt="" loading="lazy" />',
                esc_url($m[1])
            ),
            $content
        );

        // 3. Bare image URLs sitting on their own line/paragraph.
        $content = (string) preg_replace_callback(
            '#(^|\n|<br\s*/?>)\s*(https?://[^\s<>"\']+\.(?:' . $imageExt . ')(?:\?[^\s<>"\']*)?)\s*(?=\n|$|<br\s*/?>)#i',
            static fn (array $m): string => $m[1] . sprintf(
                '<img src="%s" alt="" loading="lazy" />',
                esc_url($m[2])
            ),
            $content
        );

        return $content;
    }
}
