<?php

declare(strict_types=1);

namespace Doip\Theme\Integration;

use Doip\Theme\PostType\Moment;
use Doip\Theme\Support\Options;
use WP_Post;

final class SeoMeta
{
    /** @var array<int, string> */
    private const AI_CRAWLERS = [
        'GPTBot',
        'OAI-SearchBot',
        'ChatGPT-User',
        'ClaudeBot',
        'Claude-SearchBot',
        'Claude-User',
        'PerplexityBot',
        'Perplexity-User',
        'Google-Extended',
        'Applebot-Extended',
        'Amazonbot',
        'meta-externalagent',
        'DuckAssistBot',
        'CCBot',
    ];

    public static function register(): void
    {
        add_action('wp_head', [self::class, 'renderOpenGraph'], 5);
        add_action('wp_head', [self::class, 'renderStructuredData'], 6);
        add_filter('document_title_parts', [self::class, 'filterTitle']);
        add_filter('robots_txt', [self::class, 'filterRobots'], 10, 2);
        add_filter('wp_robots', [self::class, 'filterWpRobots']);
        add_filter('wp_sitemaps_posts_query_args', [self::class, 'excludeSamplePageFromSitemap'], 10, 2);
        add_action('template_redirect', [self::class, 'renderLlmsTxt'], 0);
    }

    /**
     * @param array<string, string> $parts
     * @return array<string, string>
     */
    public static function filterTitle(array $parts): array
    {
        $siteName = (string) get_bloginfo('name');
        // Front page titles already contain the site name plus tagline, and WordPress
        // intentionally omits the separate site part there. Appending it duplicates the name.
        if ($siteName !== '' && ! isset($parts['site']) && ! isset($parts['tagline'])) {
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
            ['name'     => 'description',    'content' => $description],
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

        if (! is_singular() && $url !== '') {
            printf('<link rel="canonical" href="%s" />' . "\n", esc_url($url));
        }
    }

    public static function renderStructuredData(): void
    {
        $json = wp_json_encode(
            ['@context' => 'https://schema.org', '@graph' => self::structuredData()],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG
        );
        if (! is_string($json) || $json === '') {
            return;
        }

        printf(
            "<script type=\"application/ld+json\">%s</script>\n",
            str_replace('</', '<\\/', $json)
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function structuredData(): array
    {
        $url = self::currentUrl();
        $siteName = self::siteName();
        $baseUrl = (string) home_url('/');
        $description = self::siteDescription();
        $organizationId = trailingslashit($baseUrl) . '#organization';
        $websiteId = trailingslashit($baseUrl) . '#website';

        $organization = [
            '@type' => 'Organization',
            '@id'   => $organizationId,
            'name'  => $siteName,
            'url'   => $baseUrl,
        ];
        $website = [
            '@type'     => 'WebSite',
            '@id'       => $websiteId,
            'name'      => $siteName,
            'url'       => $baseUrl,
            'publisher' => ['@id' => $organizationId],
        ];
        if ($description !== '') {
            $organization['description'] = $description;
            $website['description'] = $description;
        }

        $graph = [$organization, $website];
        $currentDescription = self::currentDescription();

        if (is_singular() && ! is_front_page()) {
            $headline = trim((string) preg_replace('/\s+/u', ' ', wp_strip_all_tags((string) get_the_title())));
            if ($headline === '') {
                $headline = $siteName;
            }
            $article = [
                '@type'            => 'BlogPosting',
                '@id'              => $url . '#article',
                'headline'         => $headline,
                'url'              => $url,
                'mainEntityOfPage' => $url,
                'isPartOf'         => ['@id' => $websiteId],
                'publisher'        => ['@id' => $organizationId],
            ];
            if ($currentDescription !== '') {
                $article['description'] = $currentDescription;
            }
            $post = get_queried_object();
            if ($post instanceof WP_Post) {
                $published = get_the_date('c', $post);
                $modified = get_the_modified_date('c', $post);
                if (is_string($published) && $published !== '') {
                    $article['datePublished'] = $published;
                }
                if (is_string($modified) && $modified !== '') {
                    $article['dateModified'] = $modified;
                }
                $authorName = get_the_author_meta('display_name', (int) $post->post_author);
                if (is_string($authorName) && trim($authorName) !== '') {
                    $article['author'] = [
                        '@type' => 'Person',
                        'name'  => trim($authorName),
                    ];
                }
            }
            $image = self::currentImage();
            if ($image !== '') {
                $article['image'] = $image;
            }
            $graph[] = $article;
            return $graph;
        }

        $pageName = trim(wp_get_document_title());
        if ($pageName === '') {
            $pageName = $siteName;
        }
        $webpage = [
            '@type'     => (is_front_page() || is_home()) ? 'Blog' : 'CollectionPage',
            '@id'       => $url . '#webpage',
            'name'      => $pageName,
            'url'       => $url,
            'isPartOf'  => ['@id' => $websiteId],
            'publisher' => ['@id' => $organizationId],
        ];
        if ($currentDescription !== '') {
            $webpage['description'] = $currentDescription;
        }
        $graph[] = $webpage;

        return $graph;
    }

    /**
     * @param array<string, bool|string> $robots
     * @return array<string, bool|string>
     */
    public static function filterWpRobots(array $robots): array
    {
        if (is_page('sample-page')) {
            $robots['noindex'] = true;
            unset($robots['index']);
        }
        return $robots;
    }

    /**
     * @param array<string, mixed> $args
     * @return array<string, mixed>
     */
    public static function excludeSamplePageFromSitemap(array $args, string $postType): array
    {
        if ($postType !== 'page') {
            return $args;
        }
        $sample = get_page_by_path('sample-page');
        if (! $sample instanceof WP_Post) {
            return $args;
        }
        $excluded = [];
        if (isset($args['post__not_in']) && is_array($args['post__not_in'])) {
            $excluded = array_map('intval', $args['post__not_in']);
        }
        $excluded[] = (int) $sample->ID;
        $args['post__not_in'] = array_values(array_unique($excluded));
        return $args;
    }

    public static function filterRobots(string $output, bool|int|string $public): string
    {
        if (! (bool) $public) {
            return $output;
        }

        $output = trim(str_replace("\r\n", "\n", $output));
        if ($output === '') {
            $output = "User-agent: *\nDisallow: /wp-admin/\nAllow: /wp-admin/admin-ajax.php";
        }

        $lines = explode("\n", $output);
        $genericAgent = array_search('User-agent: *', array_map('trim', $lines), true);
        if ($genericAgent !== false) {
            $blockEnd = count($lines);
            for ($index = $genericAgent + 1; $index < count($lines); $index++) {
                if (preg_match('/^(User-agent:|Sitemap:)/i', trim($lines[$index])) === 1) {
                    $blockEnd = $index;
                    break;
                }
            }
            $hasRootAllow = false;
            for ($index = $genericAgent + 1; $index < $blockEnd; $index++) {
                if (trim($lines[$index]) === 'Allow: /') {
                    $hasRootAllow = true;
                    break;
                }
            }
            if (! $hasRootAllow) {
                // Insert before any trailing blank lines so the rule stays inside the User-agent: * group.
                $insertAt = $blockEnd;
                while ($insertAt > $genericAgent + 1 && trim($lines[$insertAt - 1]) === '') {
                    $insertAt--;
                }
                array_splice($lines, $insertAt, 0, ['Allow: /']);
            }
        } else {
            array_unshift($lines, 'User-agent: *', 'Allow: /');
        }
        $output = implode("\n", $lines);

        foreach (self::AI_CRAWLERS as $crawler) {
            if (preg_match('/^User-agent:\s*' . preg_quote($crawler, '/') . '$/mi', $output) === 1) {
                continue;
            }
            $output .= "\n\nUser-agent: {$crawler}\nAllow: /";
        }

        if (preg_match('/^Sitemap:\s*\S+$/mi', $output) !== 1) {
            $output .= "\nSitemap: " . esc_url_raw((string) home_url('/wp-sitemap.xml'));
        }

        return trim($output) . "\n";
    }

    public static function renderLlmsTxt(): void
    {
        $requestUri = (string) ($_SERVER['REQUEST_URI'] ?? '');
        $requestPath = (string) wp_parse_url($requestUri, PHP_URL_PATH);
        $expectedPath = (string) wp_parse_url((string) home_url('/llms.txt'), PHP_URL_PATH);
        if ($requestPath !== $expectedPath) {
            return;
        }
        if (! (bool) get_option('blog_public', '1')) {
            return;
        }

        status_header(200);
        nocache_headers();
        header('Content-Type: text/plain; charset=utf-8');
        echo self::buildLlmsTxt();
        exit;
    }

    public static function buildLlmsTxt(): string
    {
        $siteName = self::siteName();
        $description = self::siteDescription();
        $summary = $description !== ''
            ? sprintf(
                /* translators: 1: site name, 2: site description */
                __('%1$s是一个分享「%2$s」及公开文章与动态内容的网站。', 'doip'),
                $siteName,
                (string) preg_replace('/[。.]+$/u', '', $description)
            )
            : sprintf(
                /* translators: %s: site name */
                __('%s是一个分享公开文章与动态内容的网站。', 'doip'),
                $siteName
            );

        $lines = [
            '# ' . $siteName,
            '',
        ];
        if ($description !== '') {
            $lines[] = '> ' . $description;
            $lines[] = '';
        }
        $lines[] = $summary;
        $lines[] = '';
        $lines[] = '## Recent public posts';

        $posts = get_posts([
            'post_type'        => ['post', Moment::SLUG],
            'post_status'      => 'publish',
            'posts_per_page'   => 10,
            'orderby'          => 'date',
            'order'            => 'DESC',
            'has_password'     => false,
            'suppress_filters' => true,
        ]);

        $postCount = 0;
        foreach ($posts as $post) {
            $title = trim((string) preg_replace('/\s+/u', ' ', wp_strip_all_tags((string) get_the_title($post))));
            $permalink = get_permalink($post);
            if ($title === '' || ! is_string($permalink) || $permalink === '') {
                continue;
            }
            $lines[] = '- [' . $title . '](' . $permalink . ')';
            $postCount++;
        }
        if ($postCount === 0) {
            $lines[] = '- ' . __('暂无公开文章或动态。', 'doip');
        }

        return implode("\n", $lines) . "\n";
    }

    private static function siteName(): string
    {
        $name = trim((string) preg_replace('/\s+/u', ' ', (string) get_bloginfo('name')));
        if ($name !== '') {
            return $name;
        }
        $niceName = Options::get('general.nice_name', '');
        if (is_string($niceName) && trim($niceName) !== '') {
            return trim((string) preg_replace('/\s+/u', ' ', $niceName));
        }
        return 'Gleam';
    }

    private static function currentDescription(): string
    {
        if (is_singular()) {
            $excerpt = get_the_excerpt();
            if (is_string($excerpt) && trim($excerpt) !== '') {
                return wp_trim_words($excerpt, 40);
            }
        }
        return self::siteDescription();
    }

    private static function siteDescription(): string
    {
        foreach (['general.seo_description', 'general.admin_des'] as $path) {
            $value = Options::get($path, '');
            if (is_string($value) && trim($value) !== '') {
                return trim((string) preg_replace('/\s+/u', ' ', $value));
            }
        }
        return trim((string) preg_replace('/\s+/u', ' ', (string) get_bloginfo('description')));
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
        if (is_front_page()) {
            return (string) home_url('/');
        }
        if (is_home()) {
            $postsPage = (int) get_option('page_for_posts', 0);
            if ($postsPage > 0) {
                $url = get_permalink($postsPage);
                if (is_string($url) && $url !== '') {
                    return $url;
                }
            }
            return (string) home_url('/');
        }
        if (is_singular()) {
            $url = get_permalink();
            if (is_string($url) && $url !== '') {
                return $url;
            }
        }
        return (string) home_url(add_query_arg([]));
    }
}
