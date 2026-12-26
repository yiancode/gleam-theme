<?php

declare(strict_types=1);

namespace Doip\Theme\Rest;

use Doip\Theme\Support\Options;
use WP_REST_Request;
use WP_REST_Response;

final class MusicApi
{
    public const NAMESPACE = 'doip/v1';
    public const MAX_TTL   = 3600;

    /** @var array<int, string> */
    private const ALLOWED_SERVERS = ['netease', 'tencent', 'kugou', 'kuwo', 'xiami', 'baidu'];

    /** @var array<int, string> */
    private const ALLOWED_TYPES = ['playlist', 'album', 'song', 'artist', 'search'];

    public static function register(): void
    {
        register_rest_route(self::NAMESPACE, '/music/config', [
            'methods'             => 'GET',
            'callback'            => [self::class, 'config'],
            'permission_callback' => '__return_true',
        ]);
        register_rest_route(self::NAMESPACE, '/music/proxy', [
            'methods'             => 'GET',
            'callback'            => [self::class, 'proxy'],
            'permission_callback' => '__return_true',
            'args'                => [
                'server' => ['type' => 'string', 'default' => 'netease', 'enum' => self::ALLOWED_SERVERS],
                'type'   => ['type' => 'string', 'default' => 'playlist', 'enum' => self::ALLOWED_TYPES],
                'id'     => ['type' => 'string', 'pattern' => '^[A-Za-z0-9_-]+$'],
            ],
        ]);
    }

    public static function config(): WP_REST_Response
    {
        return new WP_REST_Response([
            'enabled' => (bool) Options::get('music.enabled', false),
            'server'  => (string) Options::get('music.server', 'netease'),
            'type'    => (string) Options::get('music.type', 'playlist'),
            'id'      => (string) Options::get('music.id', ''),
        ]);
    }

    /**
     * @return array{tracks: array<int, array{name: string, artist: string, url: string, cover: string}>, error: string}
     */
    public static function cachedPlaylist(): array
    {
        if (! (bool) Options::get('music.enabled', false)) {
            return ['tracks' => [], 'error' => 'disabled'];
        }
        $server = (string) Options::get('music.server', 'netease');
        $type = (string) Options::get('music.type', 'playlist');
        $id = (string) Options::get('music.id', '');
        if (! in_array($server, self::ALLOWED_SERVERS, true)) {
            $server = 'netease';
        }
        if (! in_array($type, self::ALLOWED_TYPES, true)) {
            $type = 'playlist';
        }
        if ($id === '' || preg_match('/^[A-Za-z0-9_-]{1,64}$/', $id) !== 1) {
            return ['tracks' => [], 'error' => 'no-id'];
        }

        $fetched = self::fetchUpstream($server, $type, $id);
        if ($fetched === null) {
            return ['tracks' => [], 'error' => 'upstream'];
        }
        $tracks = self::normalizeTracks($fetched);
        if ($tracks === []) {
            return ['tracks' => [], 'error' => 'unavailable'];
        }

        return ['tracks' => $tracks, 'error' => ''];
    }

    /**
     * Drop VIP-only or otherwise unplayable rows. Meting uses `pic` for the cover.
     *
     * @param mixed $decoded
     * @return array<int, array{name: string, artist: string, url: string, cover: string}>
     */
    public static function normalizeTracks(mixed $decoded): array
    {
        if (! is_array($decoded)) {
            return [];
        }
        $out = [];
        foreach ($decoded as $row) {
            if (! is_array($row)) {
                continue;
            }
            $url = '';
            if (isset($row['url']) && is_string($row['url'])) {
                $url = trim($row['url']);
            }
            if (preg_match('#^https?://#i', $url) !== 1) {
                continue;
            }
            $name = '';
            if (isset($row['name']) && is_string($row['name']) && $row['name'] !== '') {
                $name = $row['name'];
            } elseif (isset($row['title']) && is_string($row['title'])) {
                $name = $row['title'];
            }
            $artist = isset($row['artist']) && is_string($row['artist']) ? $row['artist'] : '';
            $cover = '';
            if (isset($row['pic']) && is_string($row['pic']) && preg_match('#^https?://#i', $row['pic']) === 1) {
                $cover = $row['pic'];
            } elseif (isset($row['cover']) && is_string($row['cover']) && preg_match('#^https?://#i', $row['cover']) === 1) {
                $cover = $row['cover'];
            }
            $out[] = [
                'name'   => $name !== '' ? $name : __('未命名', 'doip'),
                'artist' => $artist,
                'url'    => $url,
                'cover'  => $cover,
            ];
            if (count($out) >= 50) {
                break;
            }
        }

        return $out;
    }

    public static function proxy(WP_REST_Request $request): WP_REST_Response
    {
        if (! Options::get('music.enabled', false)) {
            return new WP_REST_Response(['error' => 'disabled'], 403);
        }
        $server = strtolower((string) $request->get_param('server'));
        $type   = strtolower((string) $request->get_param('type'));
        $id     = (string) $request->get_param('id');

        if (! in_array($server, self::ALLOWED_SERVERS, true)) {
            return new WP_REST_Response(['error' => 'invalid server'], 400);
        }
        if (! in_array($type, self::ALLOWED_TYPES, true)) {
            return new WP_REST_Response(['error' => 'invalid type'], 400);
        }
        if ($id === '' || preg_match('/^[A-Za-z0-9_-]{1,64}$/', $id) !== 1) {
            return new WP_REST_Response(['error' => 'invalid id'], 400);
        }

        if ($server !== Options::get('music.server', 'netease')
            || $type !== Options::get('music.type', 'playlist')
            || $id !== (string) Options::get('music.id', '')) {
            return new WP_REST_Response(['error' => 'not configured'], 403);
        }
        $fetched = self::fetchUpstream($server, $type, $id);
        if ($fetched === null) {
            return new WP_REST_Response(['error' => 'invalid upstream response'], 502);
        }

        return new WP_REST_Response(self::normalizeTracks($fetched));
    }

    /**
     * @return array<mixed>|null
     */
    private static function fetchUpstream(string $server, string $type, string $id): ?array
    {
        $apiBase = (string) Options::get('music.api_url', 'https://api.i-meto.com/meting/api');
        if ($apiBase === '' || preg_match('#^https?://#i', $apiBase) !== 1) {
            $apiBase = 'https://api.i-meto.com/meting/api';
        }

        $url = add_query_arg([
            'server' => $server,
            'type'   => $type,
            'id'     => $id,
        ], $apiBase);

        $cacheKey = 'doip_music_' . md5($url);
        $cached = get_transient($cacheKey);
        if (is_array($cached)) {
            /** @var array<mixed> $cached */
            return $cached;
        }

        // Back off on upstream failures and avoid retries while a request is in flight.
        if (get_transient($cacheKey . '_pending') !== false) {
            return null;
        }
        set_transient($cacheKey . '_pending', 1, 30);
        $response = wp_safe_remote_get($url, [
            'limit_response_size' => 524288,
            'redirection' => 2,
            'timeout' => 5,
            'headers' => ['Accept' => 'application/json'],
        ]);
        if (is_wp_error($response)) {
            return null;
        }
        $code = (int) wp_remote_retrieve_response_code($response);
        if ($code < 200 || $code >= 300) {
            return null;
        }

        $body = wp_remote_retrieve_body($response);
        $decoded = json_decode((string) $body, true);
        if (! is_array($decoded)) {
            return null;
        }
        set_transient($cacheKey, $decoded, self::MAX_TTL);
        delete_transient($cacheKey . '_pending');

        return $decoded;
    }
}
