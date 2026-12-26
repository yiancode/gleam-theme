<?php

declare(strict_types=1);

namespace Doip\Theme\Widget;

use WP_Query;
use WP_Widget;

final class PostsShow extends WP_Widget
{
    public function __construct()
    {
        parent::__construct(
            'doip_posts_show',
            __('拾光 · 文章列表', 'doip'),
            ['description' => __('热门 / 最新文章列表', 'doip')]
        );
    }

    public static function registerSelf(): void
    {
        register_widget(self::class);
    }

    /**
     * @param array<string, mixed> $args
     * @param array<string, mixed> $instance
     */
    public function widget($args, $instance): void
    {
        $title = isset($instance['title']) && is_string($instance['title']) ? $instance['title'] : __('热门文章', 'doip');
        $mode  = isset($instance['mode']) && is_string($instance['mode']) ? $instance['mode'] : 'views';
        $limit = isset($instance['limit']) ? (int) $instance['limit'] : 5;
        $limit = max(1, min(20, $limit));

        $queryArgs = [
            'post_type'      => 'post',
            'posts_per_page' => $limit,
            'post_status'    => 'publish',
            'no_found_rows'  => true,
        ];
        if ($mode === 'views') {
            $queryArgs['meta_key'] = '_doip_views';
            $queryArgs['orderby']  = 'meta_value_num';
            $queryArgs['order']    = 'DESC';
        }
        $query = new WP_Query($queryArgs);

        $before = is_string($args['before_widget'] ?? null) ? $args['before_widget'] : '';
        $after  = is_string($args['after_widget'] ?? null) ? $args['after_widget'] : '';
        echo $before; // phpcs:ignore
        if ($title !== '') {
            $beforeTitle = is_string($args['before_title'] ?? null) ? $args['before_title'] : '';
            $afterTitle  = is_string($args['after_title'] ?? null) ? $args['after_title'] : '';
            echo $beforeTitle . esc_html($title) . $afterTitle; // phpcs:ignore
        }
        echo '<ul class="doip-post-list">';
        while ($query->have_posts()) {
            $query->the_post();
            $pid = (int) get_the_ID();
            $views = (int) get_post_meta($pid, '_doip_views', true);
            $comments = get_comments_number();
            $permalink = (string) get_permalink();
            printf(
                '<li><a href="%s">%s</a><span class="doip-post-list__meta">%s</span></li>',
                esc_url($permalink),
                esc_html(get_the_title() ?: __('無标题', 'doip')),
                esc_html(sprintf(
                    /* translators: %1$d: comments, %2$d: views */
                    __('%1$d 评论 · %2$d 浏览', 'doip'),
                    (int) $comments,
                    $views
                ))
            );
        }
        wp_reset_postdata();
        echo '</ul>';
        echo $after; // phpcs:ignore
    }

    /**
     * @param array<string, mixed> $instance
     */
    public function form($instance): string
    {
        $title = isset($instance['title']) && is_string($instance['title']) ? $instance['title'] : __('热门文章', 'doip');
        $mode  = isset($instance['mode']) && is_string($instance['mode']) ? $instance['mode'] : 'views';
        $limit = isset($instance['limit']) ? (int) $instance['limit'] : 5;
        printf(
            '<p><label>%s<input class="widefat" name="%s" value="%s" /></label></p>',
            esc_html__('标题', 'doip'),
            esc_attr($this->get_field_name('title')),
            esc_attr($title)
        );
        printf(
            '<p><label>%s<select class="widefat" name="%s"><option value="views"%s>%s</option><option value="date"%s>%s</option></select></label></p>',
            esc_html__('排序', 'doip'),
            esc_attr($this->get_field_name('mode')),
            selected($mode, 'views', false),
            esc_html__('浏览量', 'doip'),
            selected($mode, 'date', false),
            esc_html__('最新', 'doip')
        );
        printf(
            '<p><label>%s<input class="widefat" type="number" min="1" max="20" name="%s" value="%d" /></label></p>',
            esc_html__('显示数量', 'doip'),
            esc_attr($this->get_field_name('limit')),
            $limit
        );
        return '';
    }

    /**
     * @param array<string, mixed> $new_instance
     * @param array<string, mixed> $old_instance
     * @return array<string, mixed>
     */
    public function update($new_instance, $old_instance): array
    {
        $limit = isset($new_instance['limit']) ? (int) $new_instance['limit'] : 5;
        return [
            'title' => sanitize_text_field((string) ($new_instance['title'] ?? '')),
            'mode'  => in_array((string) ($new_instance['mode'] ?? 'views'), ['views', 'date'], true)
                ? (string) $new_instance['mode']
                : 'views',
            'limit' => max(1, min(20, $limit)),
        ];
    }
}
