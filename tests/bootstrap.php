<?php

declare(strict_types=1);

if (! defined('ABSPATH')) {
    define('ABSPATH', __DIR__ . '/');
}
if (! defined('DOIP_THEME_DIR')) {
    define('DOIP_THEME_DIR', dirname(__DIR__));
}
if (! defined('DOIP_THEME_URI')) {
    define('DOIP_THEME_URI', 'https://doip.test/wp-content/themes/doip');
}
if (! defined('DOIP_THEME_VERSION')) {
    define('DOIP_THEME_VERSION', '0.1.0-test');
}

require dirname(__DIR__) . '/vendor/autoload.php';

if (! function_exists('__')) {
    function __(string $text, string $domain = 'default'): string
    {
        return $text;
    }
}
if (! function_exists('_x')) {
    function _x(string $text, string $context, string $domain = 'default'): string
    {
        return $text;
    }
}
if (! function_exists('esc_html__')) {
    function esc_html__(string $text, string $domain = 'default'): string
    {
        return $text;
    }
}
if (! function_exists('esc_attr__')) {
    function esc_attr__(string $text, string $domain = 'default'): string
    {
        return $text;
    }
}

if (! class_exists('WP_Post')) {
    class WP_Post
    {
        public int $ID = 0;
        public int|string $post_author = 0;
    }
}
