<?php

declare(strict_types=1);

namespace Doip\Theme\Support;

/**
 * Turns a user-pasted URL into a normalised, render-ready payload for the
 * three rich-media moment formats: video / audio / card.
 *
 * The parsers stay deliberately small — they recognise the providers doip
 * actually targets (Bilibili / YouTube for video, NetEase / QQ for audio) and
 * fall back to a plain link when the URL is unrecognised, rather than trying
 * to be a universal oEmbed client.
 */
final class Embed
{
    /**
     * Parse an embed URL for the given moment format.
     *
     * @return array<string, string>|null Null when there is nothing usable to store.
     */
    public static function parse(string $format, string $url): ?array
    {
        $url = trim($url);
        if (filter_var($url, FILTER_VALIDATE_URL) === false || ! preg_match('#^https?://#i', $url)) {
            return null;
        }

        return match ($format) {
            'video' => self::parseVideo($url),
            'audio' => self::parseAudio($url),
            'card'  => self::parseCard($url),
            default => null,
        };
    }

    /**
     * @return array<string, string>
     */
    private static function parseVideo(string $url): array
    {
        // Bilibili: grab the BVxxxx id from anywhere in the URL.
        if (preg_match('#(BV[0-9A-Za-z]{8,12})#', $url, $m) === 1) {
            return [
                'provider' => 'bilibili',
                'url'      => esc_url_raw($url),
                'embed'    => 'https://player.bilibili.com/player.html?bvid=' . $m[1] . '&page=1&high_quality=1',
            ];
        }

        // YouTube: youtu.be/<id>, watch?v=<id>, or /embed/<id>.
        if (preg_match('#(?:youtu\.be/|youtube\.com/(?:watch\?v=|embed/|shorts/))([A-Za-z0-9_-]{11})#', $url, $m) === 1) {
            return [
                'provider' => 'youtube',
                'url'      => esc_url_raw($url),
                'embed'    => 'https://www.youtube.com/embed/' . $m[1],
            ];
        }

        // Unknown host: keep the original as a plain external link.
        return [
            'provider' => 'link',
            'url'      => esc_url_raw($url),
            'embed'    => '',
        ];
    }

    /**
     * @return array<string, string>
     */
    private static function parseAudio(string $url): array
    {
        // NetEase Cloud Music: song or playlist id (?id=123 or #/song?id=123).
        if (preg_match('#music\.163\.com#i', $url) === 1
            && preg_match('~[?&#/]id=(\d+)~', $url, $m) === 1) {
            $isList = (bool) preg_match('#playlist#i', $url);
            return [
                'provider' => 'netease',
                'url'      => esc_url_raw($url),
                'embed'    => '//music.163.com/outchain/player?type=' . ($isList ? '0' : '2')
                    . '&id=' . $m[1] . '&auto=0&height=66',
            ];
        }

        // QQ Music: songmid/songid in the URL — render as a plain link since QQ
        // dropped reliable iframe outchain support.
        return [
            'provider' => 'link',
            'url'      => esc_url_raw($url),
            'embed'    => '',
        ];
    }

    /**
     * Fetch a remote URL and pull its title / description / cover for a link
     * card. Network failures degrade gracefully to a bare-link card.
     *
     * @return array<string, string>
     */
    private static function parseCard(string $url): array
    {
        $card = [
            'url'   => esc_url_raw($url),
            'title' => '',
            'desc'  => '',
            'image' => '',
        ];

        if (! Options::get('moment.link_previews', false)) {
            return $card;
        }
        $response = wp_safe_remote_get($url, [
            'limit_response_size' => 65536,
            'timeout'     => 5,
            'redirection' => 3,
            'user-agent'  => 'Gleam/0.5 (+link-card)',
        ]);
        if (is_wp_error($response)) {
            return $card;
        }
        $body = (string) wp_remote_retrieve_body($response);
        if ($body === '') {
            return $card;
        }
        // Only scan the head region; cards never need the whole document.
        $head = mb_substr($body, 0, 40000);

        $card['title'] = self::firstMatch([
            '#<meta[^>]+property=["\']og:title["\'][^>]+content=["\']([^"\']+)["\']#i',
            '#<meta[^>]+name=["\']twitter:title["\'][^>]+content=["\']([^"\']+)["\']#i',
            '#<title[^>]*>([^<]+)</title>#i',
        ], $head);
        $card['desc'] = self::firstMatch([
            '#<meta[^>]+property=["\']og:description["\'][^>]+content=["\']([^"\']+)["\']#i',
            '#<meta[^>]+name=["\']description["\'][^>]+content=["\']([^"\']+)["\']#i',
        ], $head);
        $image = self::firstMatch([
            '#<meta[^>]+property=["\']og:image["\'][^>]+content=["\']([^"\']+)["\']#i',
            '#<meta[^>]+name=["\']twitter:image["\'][^>]+content=["\']([^"\']+)["\']#i',
        ], $head);

        $card['title'] = mb_substr(wp_strip_all_tags(html_entity_decode($card['title'])), 0, 120);
        $card['desc']  = mb_substr(wp_strip_all_tags(html_entity_decode($card['desc'])), 0, 200);
        $card['image'] = $image !== '' ? esc_url_raw($image) : '';

        if ($card['title'] === '') {
            $host = wp_parse_url($url, PHP_URL_HOST);
            $card['title'] = is_string($host) ? $host : $url;
        }

        return $card;
    }

    /**
     * Return the first capture group that matches across an ordered list of
     * patterns, or an empty string when none hit.
     *
     * @param array<int, string> $patterns
     */
    private static function firstMatch(array $patterns, string $subject): string
    {
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $subject, $m) === 1 && isset($m[1])) {
                return trim($m[1]);
            }
        }
        return '';
    }
}
