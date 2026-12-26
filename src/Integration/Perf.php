<?php

declare(strict_types=1);

namespace Doip\Theme\Integration;

use Doip\Theme\Support\Options;

final class Perf
{
    private const EXTRA_SIZES = ['medium_large', '1536x1536', '2048x2048'];

    public static function register(): void
    {
        if ((bool) Options::get('advanced.disable_big_image_threshold', false)) {
            add_filter('big_image_size_threshold', '__return_false');
        }

        if ((bool) Options::get('advanced.strip_extra_image_sizes', false)) {
            add_filter('intermediate_image_sizes_advanced', [self::class, 'removeExtraSizes']);
        }

        add_action('init', [self::class, 'trimHead']);
    }

    /**
     * @param array<string, array<string, mixed>> $sizes
     * @return array<string, array<string, mixed>>
     */
    public static function removeExtraSizes(array $sizes): array
    {
        foreach (self::EXTRA_SIZES as $key) {
            if (isset($sizes[$key])) {
                unset($sizes[$key]);
            }
        }
        return $sizes;
    }

    public static function trimHead(): void
    {
        remove_action('wp_head', 'print_emoji_detection_script', 7);
        remove_action('wp_print_styles', 'print_emoji_styles');
        remove_action('wp_head', 'wp_generator');
        remove_action('wp_head', 'wp_shortlink_wp_head');
        remove_action('wp_head', 'rsd_link');
        remove_action('wp_head', 'wlwmanifest_link');
        remove_action('wp_head', 'wp_oembed_add_discovery_links');
        remove_action('wp_head', 'wp_oembed_add_host_js');
    }
}
