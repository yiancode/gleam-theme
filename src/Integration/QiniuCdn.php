<?php

declare(strict_types=1);

namespace Doip\Theme\Integration;

use Doip\Theme\Support\Options;

final class QiniuCdn
{
    private function __construct(
        private readonly string $domain,
        private readonly string $originPattern,
        private readonly string $basePath
    ) {
    }

    public static function register(): void
    {
        if (self::configured() === null) {
            return;
        }

        add_filter('upload_dir', [self::class, 'rewriteUploadDir']);
        add_filter('wp_get_attachment_url', [self::class, 'rewriteAttachmentUrl']);
        add_filter('wp_calculate_image_srcset', [self::class, 'rewriteSrcset']);
        add_filter('the_content', [self::class, 'rewriteContentUrls'], 20);
    }

    /**
     * @param array<string, mixed> $uploads
     * @return array<string, mixed>
     */
    public static function rewriteUploadDir(array $uploads): array
    {
        $cdn = self::configured();
        if ($cdn !== null) {
            foreach (['baseurl', 'url'] as $key) {
                if (isset($uploads[$key]) && is_string($uploads[$key])) {
                    $uploads[$key] = $cdn->replaceOrigin($uploads[$key]);
                }
            }
        }
        return $uploads;
    }

    public static function rewriteAttachmentUrl(string $url): string
    {
        return self::configured()?->replaceOrigin($url) ?? $url;
    }

    /**
     * @param array<int, array<string, mixed>>|false $sources
     * @return array<int, array<string, mixed>>|false
     */
    public static function rewriteSrcset(mixed $sources): mixed
    {
        if (! is_array($sources)) {
            return $sources;
        }
        $cdn = self::configured();
        if ($cdn === null) {
            return $sources;
        }
        foreach ($sources as $key => $source) {
            if (isset($source['url']) && is_string($source['url'])) {
                $sources[$key]['url'] = $cdn->replaceOrigin($source['url']);
            }
        }
        return $sources;
    }

    public static function rewriteContentUrls(string $html): string
    {
        $cdn = self::configured();
        if ($cdn === null) {
            return $html;
        }

        // Consume entire URLs so that a redirect's query cannot be rewritten as a separate image.
        return preg_replace_callback(
            '~(?<![\w.+:/-])(?:https?:)?//[^\s"\'<>]+~i',
            static fn (array $match): string => $cdn->replaceOrigin($match[0], true),
            $html
        ) ?? $html;
    }

    private function replaceOrigin(string $url, bool $inContent = false): string
    {
        // WordPress can feed the filtered upload directory back into the attachment and srcset hooks.
        if (str_starts_with($url, $this->domain . '/') || preg_match($this->originPattern, $url, $match) !== 1) {
            return $url;
        }

        // Keep the original path, encoded query and fragment byte for byte.
        $suffix = substr($url, strlen($match[0]));
        $prefix = $this->basePath . ($inContent ? '/wp-content/uploads/' : '/');
        return str_starts_with($suffix, $prefix) ? $this->domain . $suffix : $url;
    }

    private static function configured(): ?self
    {
        if (! Options::get('advanced.qiniu_enabled', false)) {
            return null;
        }
        $domain = self::normalize((string) Options::get('advanced.qiniu_domain', ''));
        $source = trim((string) Options::get('advanced.qiniu_origin', ''));
        $home = (string) home_url();
        $origin = self::normalize($source === '' ? $home : $source);
        if ($domain === '' || $origin === '') {
            return null;
        }

        $parts = wp_parse_url($origin);
        if (! is_array($parts) || ! isset($parts['host'])) {
            return null;
        }
        $host = preg_quote($parts['host'], '~');
        $site = wp_parse_url($home);
        $path = $parts['path'] ?? $site['path'] ?? '';
        $port = $parts['port'] ?? null;
        if ($port === null && ! str_contains($source, '://') && strcasecmp($parts['host'], $site['host'] ?? '') === 0) {
            // A bare name for this site inherits its nonstandard port, never another site's.
            $port = $site['port'] ?? null;
        }

        // Accept HTTP links saved before an HTTPS migration, with their respective default ports.
        $defaultPort = strcasecmp($parts['scheme'] ?? '', 'http') === 0 ? 80 : 443;
        if ($port === null || $port === $defaultPort) {
            $authority = '(?:https://' . $host . '(?::443)?|http://' . $host . '(?::80)?|//' . $host . ')';
        } else {
            $authority = '(?:https?:)?//' . $host . ':' . $port;
        }
        return new self($domain, '~\A' . $authority . '(?=/)~i', rtrim((string) $path, '/'));
    }

    private static function normalize(string $base): string
    {
        $base = trim($base);
        if ($base === '' || preg_match('~[\s"\'<>\\\\?#@]~', $base)) {
            return '';
        }
        if (str_starts_with($base, '//')) {
            $base = 'https:' . $base;
        } elseif (! str_contains($base, '://')) {
            $base = 'https://' . $base;
        }
        if (! preg_match('~^https?://(?:\[[^]]+\]|[^:/]+)(?::[1-9][0-9]*)?(?:/|$)~i', $base)
            || filter_var($base, FILTER_VALIDATE_URL) === false) {
            return '';
        }
        return rtrim($base, '/');
    }
}
