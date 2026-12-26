<?php

declare(strict_types=1);

namespace Doip\Theme\Support;

/**
 * Normalises the footer link bar (`footer.friend_links`).
 *
 * Accepts Gleam's `{label,url,icon,open_new}` and Pix's
 * `{sf_title,sf_link,sf_img,sf_open_new}`. Image URLs open in a lightbox
 * instead of navigating; other links honour open-in-new-tab. Values are trimmed
 * (Pix stored a leading space on at least one URL).
 */
final class FriendLinks
{
    /**
     * @return array<int, array{label: string, url: string, icon: string, openNew: bool, image: bool}>
     */
    public static function normalize(mixed $raw): array
    {
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            $raw = is_array($decoded) ? $decoded : [];
        }
        if (! is_array($raw)) {
            return [];
        }

        $items = [];
        foreach ($raw as $item) {
            if (! is_array($item)) {
                continue;
            }
            $label = self::stringField($item, ['label', 'sf_title']);
            $url   = self::stringField($item, ['url', 'sf_link']);
            $icon  = self::stringField($item, ['icon', 'sf_img']);
            if ($label === '' || $url === '') {
                continue;
            }
            $items[] = [
                'label'   => $label,
                'url'     => $url,
                'icon'    => $icon,
                'openNew' => self::flag($item['open_new'] ?? $item['sf_open_new'] ?? false),
                'image'   => self::isImageUrl($url),
            ];
        }

        return $items;
    }

    public static function isImageUrl(string $url): bool
    {
        $path = parse_url($url, PHP_URL_PATH);
        if (! is_string($path) || $path === '') {
            $path = $url;
        }

        return preg_match('/\.(?:jpe?g|png|gif|webp|avif|bmp)$/i', $path) === 1;
    }

    /**
     * @param array<string, mixed> $item
     * @param array<int, string> $keys
     */
    private static function stringField(array $item, array $keys): string
    {
        foreach ($keys as $key) {
            if (isset($item[$key]) && is_string($item[$key])) {
                return trim($item[$key]);
            }
        }

        return '';
    }

    private static function flag(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }
        if (is_int($value) || is_float($value)) {
            return (int) $value === 1;
        }
        if (is_string($value)) {
            return in_array(strtolower(trim($value)), ['1', 'true', 'yes', 'on'], true);
        }

        return false;
    }
}
