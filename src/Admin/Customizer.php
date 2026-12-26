<?php

declare(strict_types=1);

namespace Doip\Theme\Admin;

use WP_Customize_Manager;

final class Customizer
{
    /** @var array<string, string> */
    private const SOCIAL_KEYS = [
        'wechat'   => '微信 (URL 或二维码图片地址)',
        'weibo'    => '微博',
        'bilibili' => 'Bilibili',
        'youtube'  => 'YouTube',
        'github'   => 'GitHub',
        'email'    => 'Email (mailto:…)',
        'rss'      => 'RSS',
        'twitter'  => 'X / Twitter',
    ];

    public static function register(WP_Customize_Manager $wp_customize): void
    {
        $wp_customize->add_section('doip_identity', [
            'title'    => __('拾光 · 站点身份', 'doip'),
            'priority' => 30,
        ]);

        $wp_customize->add_setting('doip_live_motto', [
            'type'              => 'theme_mod',
            'transport'         => 'postMessage',
            'sanitize_callback' => 'sanitize_text_field',
            'default'           => '凡事一切发生皆有利于我！',
        ]);
        $wp_customize->add_control('doip_live_motto', [
            'section' => 'doip_identity',
            'label'   => __('右侧格言', 'doip'),
            'type'    => 'text',
        ]);

        $wp_customize->add_section('doip_socials', [
            'title'    => __('拾光 · 社交链接', 'doip'),
            'priority' => 35,
        ]);

        foreach (self::SOCIAL_KEYS as $key => $label) {
            $settingId = 'doip_social_' . $key;
            $wp_customize->add_setting($settingId, [
                'type'              => 'theme_mod',
                'sanitize_callback' => 'esc_url_raw',
                'default'           => '',
            ]);
            $wp_customize->add_control($settingId, [
                'section' => 'doip_socials',
                'label'   => $label,
                'type'    => 'url',
            ]);
        }
    }
}
