<?php

declare(strict_types=1);

namespace Doip\Theme\Widget;

use WP_Widget;

final class Profile extends WP_Widget
{
    public function __construct()
    {
        parent::__construct(
            'doip_profile',
            __('拾光 · 博主信息', 'doip'),
            ['description' => __('头像、昵称、简介卡片', 'doip')]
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
        $title  = isset($instance['title']) && is_string($instance['title']) ? $instance['title'] : '';
        $avatar = isset($instance['avatar']) && is_string($instance['avatar']) ? $instance['avatar'] : '';
        $bio    = isset($instance['bio']) && is_string($instance['bio']) ? $instance['bio'] : '';

        $before = is_string($args['before_widget'] ?? null) ? $args['before_widget'] : '';
        $after  = is_string($args['after_widget'] ?? null) ? $args['after_widget'] : '';
        echo $before; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        if ($title !== '') {
            $beforeTitle = is_string($args['before_title'] ?? null) ? $args['before_title'] : '';
            $afterTitle  = is_string($args['after_title'] ?? null) ? $args['after_title'] : '';
            echo $beforeTitle . esc_html($title) . $afterTitle; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        }
        if ($avatar !== '') {
            printf('<img class="doip-profile__avatar" src="%s" alt="" loading="lazy" />', esc_url($avatar));
        }
        if ($bio !== '') {
            echo '<p class="doip-profile__bio">' . esc_html($bio) . '</p>';
        }
        echo $after; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    }

    /**
     * @param array<string, mixed> $instance
     */
    public function form($instance): string
    {
        $title  = isset($instance['title']) && is_string($instance['title']) ? $instance['title'] : '';
        $avatar = isset($instance['avatar']) && is_string($instance['avatar']) ? $instance['avatar'] : '';
        $bio    = isset($instance['bio']) && is_string($instance['bio']) ? $instance['bio'] : '';
        printf(
            '<p><label>%s<input class="widefat" name="%s" value="%s" /></label></p>',
            esc_html__('标题', 'doip'),
            esc_attr($this->get_field_name('title')),
            esc_attr($title)
        );
        printf(
            '<p><label>%s<input class="widefat" name="%s" value="%s" placeholder="https://" /></label></p>',
            esc_html__('头像 URL', 'doip'),
            esc_attr($this->get_field_name('avatar')),
            esc_attr($avatar)
        );
        printf(
            '<p><label>%s<textarea class="widefat" rows="3" name="%s">%s</textarea></label></p>',
            esc_html__('简介', 'doip'),
            esc_attr($this->get_field_name('bio')),
            esc_textarea($bio)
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
            'title'  => sanitize_text_field((string) ($new_instance['title'] ?? '')),
            'avatar' => esc_url_raw((string) ($new_instance['avatar'] ?? '')),
            'bio'    => sanitize_textarea_field((string) ($new_instance['bio'] ?? '')),
        ];
    }
}
