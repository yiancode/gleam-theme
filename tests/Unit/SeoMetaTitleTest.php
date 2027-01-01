<?php

declare(strict_types=1);

namespace Doip\Theme\Tests\Unit;

use Brain\Monkey;
use Brain\Monkey\Functions;
use Doip\Theme\Integration\SeoMeta;
use Doip\Theme\Support\Options;
use PHPUnit\Framework\TestCase;
use WP_Post;

final class SeoMetaTitleTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Monkey\setUp();
        Options::flush();
    }

    protected function tearDown(): void
    {
        Options::flush();
        Monkey\tearDown();
        parent::tearDown();
    }

    public function testFilterAddsMissingSiteName(): void
    {
        Functions\when('get_bloginfo')->justReturn('doip');
        $out = SeoMeta::filterTitle(['title' => 'Hello']);
        self::assertSame('doip', $out['site']);
        self::assertSame('Hello', $out['title']);
    }

    public function testFilterKeepsExistingSite(): void
    {
        Functions\when('get_bloginfo')->justReturn('doip');
        $out = SeoMeta::filterTitle(['title' => 'Hello', 'site' => 'custom-site']);
        self::assertSame('custom-site', $out['site']);
    }

    public function testFilterIgnoresEmptySiteName(): void
    {
        Functions\when('get_bloginfo')->justReturn('');
        $out = SeoMeta::filterTitle(['title' => 'Hello']);
        self::assertArrayNotHasKey('site', $out);
    }

    public function testFilterSkipsSiteWhenFrontPageTaglinePresent(): void
    {
        Functions\when('get_bloginfo')->justReturn('Example Blog');
        $out = SeoMeta::filterTitle(['title' => 'Example Blog', 'tagline' => 'Notes']);
        self::assertArrayNotHasKey('site', $out);
        self::assertSame('Notes', $out['tagline']);
    }

    public function testFilterRobotsAllowsTheSiteAndAiCrawlers(): void
    {
        $robots = SeoMeta::filterRobots(
            "User-agent: *\nDisallow: /wp-admin/\nAllow: /wp-admin/admin-ajax.php\n\nSitemap: https://doip.test/wp-sitemap.xml",
            true
        );

        self::assertStringContainsString("User-agent: *\nDisallow: /wp-admin/\nAllow: /wp-admin/admin-ajax.php\nAllow: /\n\nSitemap: https://doip.test/wp-sitemap.xml", $robots);
        foreach ([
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
        ] as $crawler) {
            self::assertStringContainsString("User-agent: {$crawler}\nAllow: /", $robots);
        }
        self::assertStringContainsString('Sitemap: https://doip.test/wp-sitemap.xml', $robots);
    }

    public function testFilterRobotsRespectsNonPublicSite(): void
    {
        $original = "User-agent: *\nDisallow: /\n";
        self::assertSame($original, SeoMeta::filterRobots($original, false));
        self::assertSame($original, SeoMeta::filterRobots($original, '0'));
    }

    public function testStructuredDataBuildsBlogGraphOnHome(): void
    {
        Functions\when('is_front_page')->justReturn(true);
        Functions\when('is_home')->justReturn(false);
        Functions\when('is_singular')->justReturn(false);
        Functions\when('home_url')->justReturn('https://example.test/');
        Functions\when('trailingslashit')->alias(static fn (string $value): string => rtrim($value, '/') . '/');
        Functions\when('wp_get_document_title')->justReturn('Example Blog - Tagline');
        Functions\when('get_bloginfo')->alias(static fn (string $show = ''): string => $show === 'name' ? 'Example Blog' : 'Fallback tagline');
        Functions\when('get_option')->justReturn(['general' => ['seo_description' => "Line one\nLine two。"]]);

        $graph = SeoMeta::structuredData();

        self::assertCount(3, $graph);
        self::assertSame('Organization', $graph[0]['@type']);
        self::assertSame('Example Blog', $graph[0]['name']);
        self::assertSame('Line one Line two。', $graph[0]['description']);
        self::assertSame('WebSite', $graph[1]['@type']);
        self::assertSame('Blog', $graph[2]['@type']);
        self::assertSame('Example Blog - Tagline', $graph[2]['name']);
    }

    public function testStructuredDataBuildsBlogPostingOnSingular(): void
    {
        $post = new WP_Post();
        $post->ID = 7;
        $post->post_author = 3;

        Functions\when('is_front_page')->justReturn(false);
        Functions\when('is_home')->justReturn(false);
        Functions\when('is_singular')->justReturn(true);
        Functions\when('home_url')->justReturn('https://example.test/');
        Functions\when('get_permalink')->justReturn('https://example.test/posts/7/');
        Functions\when('trailingslashit')->alias(static fn (string $value): string => rtrim($value, '/') . '/');
        Functions\when('get_bloginfo')->alias(static fn (string $show = ''): string => $show === 'name' ? 'Example Blog' : '');
        Functions\when('get_option')->justReturn([]);
        Functions\when('get_the_excerpt')->justReturn('Post summary');
        Functions\when('wp_trim_words')->alias(static fn (string $text): string => $text);
        Functions\when('get_the_title')->justReturn("Post\nTitle");
        Functions\when('wp_strip_all_tags')->alias(static fn (string $text): string => strip_tags($text));
        Functions\when('get_queried_object')->justReturn($post);
        Functions\when('get_the_date')->justReturn('2026-12-28T10:00:00+08:00');
        Functions\when('get_the_modified_date')->justReturn('2026-12-29T10:00:00+08:00');
        Functions\when('get_the_author_meta')->justReturn('Author Name');
        Functions\when('get_the_ID')->justReturn(7);
        Functions\when('get_the_post_thumbnail_url')->justReturn('https://example.test/cover.jpg');

        $graph = SeoMeta::structuredData();

        self::assertCount(3, $graph);
        self::assertSame('BlogPosting', $graph[2]['@type']);
        self::assertSame('Post Title', $graph[2]['headline']);
        self::assertSame('2026-12-28T10:00:00+08:00', $graph[2]['datePublished']);
        self::assertSame('2026-12-29T10:00:00+08:00', $graph[2]['dateModified']);
        self::assertSame(['@type' => 'Person', 'name' => 'Author Name'], $graph[2]['author']);
        self::assertSame('https://example.test/cover.jpg', $graph[2]['image']);
    }

    public function testSamplePageNoindexAndSitemapExclusion(): void
    {
        $sample = new WP_Post();
        $sample->ID = 2;

        Functions\when('is_page')->alias(static fn (string $slug): bool => $slug === 'sample-page');
        Functions\when('get_page_by_path')->alias(static fn (string $path): ?WP_Post => $path === 'sample-page' ? $sample : null);

        $robots = SeoMeta::filterWpRobots(['index' => true, 'max-image-preview' => 'large']);
        self::assertTrue($robots['noindex']);
        self::assertArrayNotHasKey('index', $robots);

        $pageArgs = SeoMeta::excludeSamplePageFromSitemap(['post__not_in' => [9]], 'page');
        self::assertSame([9, 2], $pageArgs['post__not_in']);

        $postArgs = SeoMeta::excludeSamplePageFromSitemap(['post__not_in' => [9]], 'post');
        self::assertSame([9], $postArgs['post__not_in']);
    }

    public function testBuildLlmsTxtNormalizesMultilineTitlesAndUsesSiteInfo(): void
    {
        $post = new WP_Post();
        $post->ID = 42;

        Functions\when('get_bloginfo')->alias(static fn (string $show = ''): string => $show === 'name' ? 'Example Blog' : 'Site tagline');
        Functions\when('get_option')->justReturn([]);
        Functions\when('get_posts')->justReturn([$post]);
        Functions\when('get_the_title')->justReturn("First line\n  <b>Second</b>\tline");
        Functions\when('wp_strip_all_tags')->alias(static fn (string $text): string => strip_tags($text));
        Functions\when('get_permalink')->justReturn('https://example.test/post-42/');

        $llms = SeoMeta::buildLlmsTxt();

        self::assertStringContainsString("# Example Blog\n\n> Site tagline\n", $llms);
        self::assertStringContainsString("Example Blog是一个分享「Site tagline」及公开文章与动态内容的网站。\n", $llms);
        self::assertStringContainsString("## Recent public posts\n- [First line Second line](https://example.test/post-42/)\n", $llms);
    }
}
