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

    public function testFilterRobotsAllowsTheSiteAndAiCrawlers(): void
    {
        $robots = SeoMeta::filterRobots(
            "User-agent: *\nDisallow: /wp-admin/\nAllow: /wp-admin/admin-ajax.php\n\nSitemap: https://doip.test/wp-sitemap.xml",
            true
        );

        self::assertStringContainsString("User-agent: *\nDisallow: /wp-admin/\nAllow: /wp-admin/admin-ajax.php\nAllow: /\n\nSitemap: https://doip.test/wp-sitemap.xml", $robots);
        foreach (['GPTBot', 'OAI-SearchBot', 'ChatGPT-User', 'ClaudeBot', 'PerplexityBot', 'Google-Extended'] as $crawler) {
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

    public function testStructuredDataUsesDynamicSiteMetadata(): void
    {
        Functions\when('is_front_page')->justReturn(true);
        Functions\when('is_home')->justReturn(false);
        Functions\when('home_url')->justReturn('https://example.test/');
        Functions\when('trailingslashit')->alias(static fn (string $value): string => rtrim($value, '/') . '/');
        Functions\when('get_bloginfo')->alias(static fn (string $show = ''): string => $show === 'name' ? 'Example Blog' : 'Fallback tagline');
        Functions\when('get_option')->justReturn(['general' => ['seo_description' => "Line one\nLine two。"]]);

        $graph = SeoMeta::structuredData();

        self::assertCount(4, $graph);
        self::assertSame('Organization', $graph[0]['@type']);
        self::assertSame('Example Blog', $graph[0]['name']);
        self::assertSame('Line one Line two。', $graph[0]['description']);
        self::assertSame('WebSite', $graph[1]['@type']);
        self::assertSame(['Blog', 'BlogPosting'], $graph[2]['@type']);
        self::assertSame('FAQPage', $graph[3]['@type']);
        self::assertSame(
            'Example Blog：Line one Line two。本站发布公开的文章与动态内容。',
            $graph[3]['mainEntity'][0]['acceptedAnswer']['text']
        );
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
