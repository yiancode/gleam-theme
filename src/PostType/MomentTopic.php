<?php

declare(strict_types=1);

namespace Doip\Theme\PostType;

final class MomentTopic
{
    public const SLUG = 'moment_topic';

    /** @var array<int, array{slug: string, name: string}> */
    private const DEFAULT_TERMS = [
        ['slug' => 'trending', 'name' => '热门'],
        ['slug' => 'topic',    'name' => '话题'],
        ['slug' => 'daily',    'name' => '日常'],
        ['slug' => 'featured', 'name' => '精华'],
    ];

    public static function register(): void
    {
        $labels = [
            'name'          => __('动态话题', 'doip'),
            'singular_name' => __('动态话题', 'doip'),
            'search_items'  => __('搜索话题', 'doip'),
            'all_items'     => __('所有话题', 'doip'),
            'edit_item'     => __('编辑话题', 'doip'),
            'update_item'   => __('更新话题', 'doip'),
            'add_new_item'  => __('新话题', 'doip'),
            'new_item_name' => __('新话题名', 'doip'),
            'menu_name'     => __('话题', 'doip'),
        ];

        register_taxonomy(self::SLUG, [Moment::SLUG], [
            'labels'            => $labels,
            'public'            => true,
            'hierarchical'      => true,
            'show_ui'           => true,
            'show_in_rest'      => true,
            'show_admin_column' => true,
            'query_var'         => true,
            'rewrite'           => ['slug' => 'topic', 'with_front' => false],
        ]);
    }

    public static function seedDefaultTerms(): void
    {
        if (get_option('doip_topic_seeded') === 'yes') {
            return;
        }
        foreach (self::DEFAULT_TERMS as $term) {
            if (! term_exists($term['slug'], self::SLUG)) {
                wp_insert_term($term['name'], self::SLUG, ['slug' => $term['slug']]);
            }
        }
        update_option('doip_topic_seeded', 'yes');
    }
}
