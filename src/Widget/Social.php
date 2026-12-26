<?php

declare(strict_types=1);

namespace Doip\Theme\Widget;

use WP_Widget;

final class Social extends WP_Widget
{
    public function __construct()
    {
        parent::__construct(
            'doip_social',
            __('拾光 · 社交信息', 'doip'),
            ['description' => __('显示微信 / 微博 / B站 / GitHub 等链接', 'doip')]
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
        $title = isset($instance['title']) && is_string($instance['title']) ? $instance['title'] : __('社交信息', 'doip');
        $links = isset($instance['links']) && is_string($instance['links']) ? $instance['links'] : '';
        $before = is_string($args['before_widget'] ?? null) ? $args['before_widget'] : '';
        $after  = is_string($args['after_widget'] ?? null) ? $args['after_widget'] : '';
        echo $before; // phpcs:ignore
        if ($title !== '') {
            $beforeTitle = is_string($args['before_title'] ?? null) ? $args['before_title'] : '';
            $afterTitle  = is_string($args['after_title'] ?? null) ? $args['after_title'] : '';
            echo $beforeTitle . esc_html($title) . $afterTitle; // phpcs:ignore
        }
        echo '<ul class="doip-social">';
        foreach (preg_split('/\r?\n/', $links) ?: [] as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            [$label, $url] = array_pad(array_map('trim', explode('|', $line, 2)), 2, '');
            if ($url === '') {
                continue;
            }
            printf(
                '<li><a href="%s" target="_blank" rel="noopener noreferrer">%s</a></li>',
                esc_url($url),
                esc_html($label !== '' ? $label : $url)
            );
        }
        echo '</ul>';
        echo $after; // phpcs:ignore
    }

    /**
     * @param array<string, mixed> $instance
     */
    public function form($instance): string
    {
        $title = isset($instance['title']) && is_string($instance['title']) ? $instance['title'] : '';
        $links = isset($instance['links']) && is_string($instance['links']) ? $instance['links'] : '';
        printf(
            '<p><label>%s<input class="widefat" name="%s" value="%s" /></label></p>',
            esc_html__('标题', 'doip'),
            esc_attr($this->get_field_name('title')),
            esc_attr($title)
        );
        printf(
            '<p><label>%s<textarea class="widefat" rows="6" name="%s" placeholder="微信 | https://...">%s</textarea></label></p>',
            esc_html__('每行一个：名称 | 链接', 'doip'),
            esc_attr($this->get_field_name('links')),
            esc_textarea($links)
        );
        return '';
    }

    /**
     * @param array<string, mixed> $new_instance
     * @param array<string, mixed> $old_instance
     * @return array<string, string>
     */
    public function update($new_instance, $old_instance): array
    {
        return [
            'title' => sanitize_text_field((string) ($new_instance['title'] ?? '')),
            'links' => sanitize_textarea_field((string) ($new_instance['links'] ?? '')),
        ];
    }
}
