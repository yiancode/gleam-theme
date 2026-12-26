<?php

declare(strict_types=1);

namespace Doip\Theme\Support;

/**
 * The public articles list is a page (slug `article`, template page-posts.php),
 * not a post type archive. Posts have no archive, so the old
 * get_post_type_archive_link('post') ?: home_url('/') fallback pointed at the homepage.
 */
final class ArticleArchive
{
    public const PAGE_PATH = 'article';

    public const TEMPLATE = 'page-templates/page-posts.php';

    public static function url(): string
    {
        $id = (int) Options::get('general.article_page_id', 0);
        $page = $id > 0 && get_post_status($id) === 'publish' && get_page_template_slug($id) === self::TEMPLATE
            ? get_post($id)
            : get_page_by_path(self::PAGE_PATH);
        if ($page instanceof \WP_Post) {
            $permalink = get_permalink($page);
            if (is_string($permalink) && $permalink !== '') {
                return $permalink;
            }
        }

        $archive = get_post_type_archive_link('post');
        if (is_string($archive) && $archive !== '') {
            return $archive;
        }

        return (string) home_url('/?post_type=post');
    }

    /**
     * True on the articles page and on individual posts.
     * Never true on the homepage, even when that page is also the blog index.
     */
    public static function isCurrent(): bool
    {
        if (is_front_page()) {
            return false;
        }

        return is_page(self::PAGE_PATH)
            || is_page_template(self::TEMPLATE)
            || is_singular('post')
            || is_post_type_archive('post');
    }
}
