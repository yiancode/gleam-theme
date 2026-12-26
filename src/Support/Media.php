<?php

declare(strict_types=1);

namespace Doip\Theme\Support;

final class Media
{
    /** @var array<string, int> */
    private static array $attachmentIdCache = [];

    public static function flushCache(): void
    {
        self::$attachmentIdCache = [];
    }

    private static function attachmentId(string $url): int
    {
        return self::$attachmentIdCache[$url] ??= attachment_url_to_postid($url);
    }

    public static function renderHeroImage(string $url, string $alt): string
    {
        $id = self::attachmentId($url);
        if ($id > 0) {
            $image = wp_get_attachment_image($id, 'large', false, [
                'class' => 'doip-hero__image',
                'alt' => $alt,
                'loading' => 'eager',
                'decoding' => 'async',
                'fetchpriority' => 'high',
                'sizes' => '(max-width: 960px) 100vw, 640px',
            ]);
            if ($image !== '') {
                return $image;
            }
        }

        return sprintf(
            '<img class="doip-hero__image" src="%s" alt="%s" loading="eager" decoding="async" fetchpriority="high" />',
            esc_url($url),
            esc_attr($alt)
        );
    }

    /** @param array<array-key, mixed> $item */
    public static function renderMomentTileImage(array $item, int $galleryCount): string
    {
        $src = is_string($item['src'] ?? null) ? $item['src'] : '';
        $thumb = is_string($item['thumb'] ?? null) ? $item['thumb'] : '';
        $alt = is_string($item['alt'] ?? null) ? $item['alt'] : '';
        $w = $item['w'] ?? null;
        $h = $item['h'] ?? null;

        $id = $src !== '' && ($thumb === '' || $thumb === $src) ? self::attachmentId($src) : 0;
        if ($id > 0) {
            $image = wp_get_attachment_image($id, 'doip-moment-thumb', false, [
                'alt' => $alt,
                'loading' => 'lazy',
                'decoding' => 'async',
                'sizes' => $galleryCount === 1 ? '(max-width: 640px) 100vw, 600px' : '(max-width: 640px) 33vw, 200px',
            ]);
            if ($image !== '') {
                return $image;
            }
        }

        $dimensions = is_int($w) && $w > 0 && is_int($h) && $h > 0
            ? sprintf(' width="%d" height="%d"', $w, $h)
            : '';

        return sprintf(
            '<img src="%s" alt="%s" loading="lazy" decoding="async"%s />',
            esc_url($thumb !== '' ? $thumb : $src),
            esc_attr($alt),
            $dimensions
        );
    }
}
