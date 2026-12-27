<?php

declare(strict_types=1);

namespace Doip\Theme\Tests\Unit;

use Brain\Monkey;
use Brain\Monkey\Functions;
use Doip\Theme\Support\ArticleArchive;
use PHPUnit\Framework\TestCase;
use WP_Post;

final class ArticleArchiveTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Monkey\setUp();
        \Doip\Theme\Support\Options::flush();
        Functions\when('get_option')->justReturn([]);
        Functions\when('get_query_var')->justReturn('');
        Functions\when('get_post_status')->justReturn('publish');
        Functions\when('get_post_type')->justReturn('page');
        Functions\when('get_page_template_slug')->justReturn(ArticleArchive::TEMPLATE);
        Functions\when('home_url')->justReturn('https://example.test/');
        Functions\when('is_category')->justReturn(false);
        Functions\when('is_tag')->justReturn(false);
    }

    protected function tearDown(): void
    {
        Monkey\tearDown();
        parent::tearDown();
    }

    public function testUrlUsesArticlePagePermalink(): void
    {
        $page = new WP_Post();
        $page->ID = 22;
        Functions\when('get_page_by_path')->justReturn($page);
        Functions\when('get_permalink')->justReturn('https://example.test/article/');

        self::assertSame('https://example.test/article/', ArticleArchive::url());
    }

    public function testUrlFallsBackWhenThePageIsMissing(): void
    {
        Functions\when('get_page_by_path')->justReturn(null);
        Functions\when('get_post_type_archive_link')->justReturn(false);
        Functions\when('home_url')->justReturn('https://example.test/?post_type=post');

        self::assertSame('https://example.test/?post_type=post', ArticleArchive::url());
    }

    public function testUrlSkipsEmptyPermalink(): void
    {
        $page = new WP_Post();
        $page->ID = 22;
        Functions\when('get_page_by_path')->justReturn($page);
        Functions\when('get_permalink')->justReturn(false);
        Functions\when('get_post_type_archive_link')->justReturn('https://example.test/posts/');

        self::assertSame('https://example.test/posts/', ArticleArchive::url());
    }

    public function testHomepageIsNotTheArticlesItem(): void
    {
        Functions\when('is_front_page')->justReturn(true);
        Functions\when('is_page')->justReturn(true);
        Functions\when('is_page_template')->justReturn(true);
        Functions\when('is_singular')->justReturn(false);
        Functions\when('is_post_type_archive')->justReturn(false);

        self::assertFalse(ArticleArchive::isCurrent());
    }

    public function testArticlePageIsCurrent(): void
    {
        Functions\when('is_front_page')->justReturn(false);
        Functions\when('is_page')->alias(static fn (string $page): bool => $page === ArticleArchive::PAGE_PATH);
        Functions\when('is_page_template')->justReturn(true);
        Functions\when('is_singular')->justReturn(false);
        Functions\when('is_post_type_archive')->justReturn(false);

        self::assertTrue(ArticleArchive::isCurrent());
    }

    public function testDraftAndNonListingPagesNeverBecomePublicTargets(): void
    {
        $page = new WP_Post();
        $page->ID = 44;
        Functions\when('get_page_by_path')->justReturn($page);
        Functions\when('get_post_type_archive_link')->justReturn('https://example.test/');
        Functions\when('home_url')->alias(static fn ($path) => 'https://example.test' . $path);
        Functions\expect('get_permalink')->never();
        Functions\when('get_post_status')->justReturn('draft');
        self::assertSame('https://example.test/?post_type=post', ArticleArchive::url());
        Functions\when('get_post_status')->justReturn('publish');
        Functions\when('get_page_template_slug')->justReturn('');
        self::assertSame('https://example.test/?post_type=post', ArticleArchive::url());
    }

    public function testSinglePostIsCurrent(): void
    {
        Functions\when('is_front_page')->justReturn(false);
        Functions\when('is_page')->justReturn(false);
        Functions\when('is_page_template')->justReturn(false);
        Functions\when('is_singular')->alias(static fn (string $type): bool => $type === 'post');
        Functions\when('is_post_type_archive')->justReturn(false);

        self::assertTrue(ArticleArchive::isCurrent());
    }
}
