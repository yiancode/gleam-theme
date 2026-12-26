<?php

declare(strict_types=1);

namespace Doip\Theme\Integration;

use Doip\Theme\Support\Options;

final class SeoMeta
{
    public static function register(): void
    {
        add_action('wp_head', [self::class, 'renderOpenGraph'], 5);
        add_filter('document_title_parts', [self::class, 'filterTitle']);
    }

    /**
     * @param array<string, string> $parts
     * @return array<string, string>
     */
    public static function filterTitle(array $parts): array
    {
        $siteName = (string) get_bloginfo('name');
        if ($siteName !== '' && ! isset($parts['site'])) {
            $parts['site'] = $siteName;
        }
        return $parts;
    }

    public static function renderOpenGraph(): void
    {
        $title = trim(wp_get_document_title());
        $siteName = (string) get_bloginfo('name');
        $description = self::currentDescription();
        $image = self::currentImage();
        $url = self::currentUrl();
        $type = (is_singular() && ! is_front_page()) ? 'article' : 'website';

        $tags = [
            ['property' => 'og:site_name',   'content' => $siteName],
            ['property' => 'og:type',        'content' => $type],
            ['property' => 'og:title',       'content' => $title],
            ['property' => 'og:url',         'content' => $url],
            ['property' => 'og:description', 'content' => $description],
            ['name'     => 'twitter:card',   'content' => 'summary_large_image'],
            ['name'     => 'twitter:title',  'content' => $title],
            ['name'     => 'twitter:description', 'content' => $description],
        ];
        if ($image !== '') {
            $tags[] = ['property' => 'og:image', 'content' => $image];
            $tags[] = ['name' => 'twitter:image', 'content' => $image];
        }

        foreach ($tags as $tag) {
            $content = (string) $tag['content'];
            if ($content === '') {
                continue;
            }
            if (isset($tag['property'])) {
                printf(
                    '<meta property="%1$s" content="%2$s" />' . "\n",
                    esc_attr($tag['property']),
                    esc_attr($content)
                );
            } elseif (isset($tag['name'])) {
                printf(
                    '<meta name="%1$s" content="%2$s" />' . "\n",
                    esc_attr($tag['name']),
                    esc_attr($content)
                );
            }
        }
    }

    private static function currentDescription(): string
    {
        if (is_singular()) {
            $excerpt = get_the_excerpt();
            if (is_string($excerpt) && $excerpt !== '') {
                return wp_trim_words($excerpt, 40);
            }
        }
        $fallback = (string) Options::get('general.seo_description', '');
        if ($fallback !== '') {
            return $fallback;
        }
        return (string) get_bloginfo('description');
    }

    private static function currentImage(): string
    {
        if (is_singular()) {
            $pid = get_the_ID();
            if (is_int($pid) && $pid > 0) {
                $thumb = get_the_post_thumbnail_url($pid, 'full');
                if (is_string($thumb) && $thumb !== '') {
                    return $thumb;
                }
            }
        }
        $logo = (string) Options::get('header.site_logo', '');
        return $logo;
    }

    private static function currentUrl(): string
    {
        if (is_singular()) {
            $url = get_permalink();
            if (is_string($url) && $url !== '') {
                return $url;
            }
        }
        return (string) home_url(add_query_arg([]));
    }
}
