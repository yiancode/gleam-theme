<?php

declare(strict_types=1);

namespace Doip\Theme\Integration;

use Doip\Theme\Support\Options;

final class QiniuCdn
{
    public static function register(): void
    {
        if (! Options::get('advanced.qiniu_enabled', false)) {
            return;
        }
        $domain = self::normalize((string) Options::get('advanced.qiniu_domain', ''));
        if ($domain === '') {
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
        $domain = self::normalize((string) Options::get('advanced.qiniu_domain', ''));
        if ($domain === '') {
            return $uploads;
        }
        if (isset($uploads['baseurl']) && is_string($uploads['baseurl'])) {
            $uploads['baseurl'] = self::swapHost($uploads['baseurl'], $domain);
        }
        if (isset($uploads['url']) && is_string($uploads['url'])) {
            $uploads['url'] = self::swapHost($uploads['url'], $domain);
        }
        return $uploads;
    }

    public static function rewriteAttachmentUrl(string $url): string
    {
        $domain = self::normalize((string) Options::get('advanced.qiniu_domain', ''));
        if ($domain === '') {
            return $url;
        }
        return self::swapHost($url, $domain);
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
        $domain = self::normalize((string) Options::get('advanced.qiniu_domain', ''));
        if ($domain === '') {
            return $sources;
        }
        foreach ($sources as $key => $source) {
            if (isset($source['url']) && is_string($source['url'])) {
                $sources[$key]['url'] = self::swapHost($source['url'], $domain);
            }
        }
        return $sources;
    }

    public static function rewriteContentUrls(string $html): string
    {
        $domain = self::normalize((string) Options::get('advanced.qiniu_domain', ''));
        if ($domain === '') {
            return $html;
        }
        $origin = (string) Options::get('advanced.qiniu_origin', '');
        if ($origin === '') {
            $origin = (string) home_url();
        }
        $originHost = self::hostOnly($origin);
        if ($originHost === '') {
            return $html;
        }
        $pattern = '#https?://' . preg_quote($originHost, '#') . '(/wp-content/uploads/[^"\'\s<>]+)#i';
        return (string) preg_replace_callback($pattern, static function (array $match) use ($domain): string {
            return $domain . $match[1];
        }, $html);
    }

    private static function swapHost(string $url, string $domain): string
    {
        $parts = wp_parse_url($url);
        if (! is_array($parts) || ! isset($parts['path'])) {
            return $url;
        }
        $path = (string) $parts['path'];
        $query = isset($parts['query']) && is_string($parts['query']) ? '?' . $parts['query'] : '';
        return rtrim($domain, '/') . $path . $query;
    }

    private static function normalize(string $domain): string
    {
        if ($domain === '') {
            return '';
        }
        if (! preg_match('#^https?://#i', $domain)) {
            $domain = 'https://' . $domain;
        }
        return rtrim($domain, '/');
    }

    private static function hostOnly(string $url): string
    {
        $host = wp_parse_url($url, PHP_URL_HOST);
        return is_string($host) ? $host : '';
    }
}
