<?php

declare(strict_types=1);

namespace Doip\Theme\Tests\Unit;

use Brain\Monkey;
use Brain\Monkey\Functions;
use Doip\Theme\Support\Media;
use PHPUnit\Framework\TestCase;

final class MediaTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Monkey\setUp();
        Functions\when('esc_url')->returnArg();
        Functions\when('esc_attr')->alias('htmlspecialchars');
    }

    protected function tearDown(): void
    {
        Media::flushCache();
        Monkey\tearDown();
        parent::tearDown();
    }

    public function testHeroAndTileShareAttachmentLookup(): void
    {
        Functions\expect('attachment_url_to_postid')->once()->with('a.jpg')->andReturn(42);
        Functions\expect('wp_get_attachment_image')->once()->with(42, 'large', false, [
            'class' => 'doip-hero__image',
            'alt' => 'Hero',
            'loading' => 'eager',
            'decoding' => 'async',
            'fetchpriority' => 'high',
            'sizes' => '(max-width: 960px) 100vw, 640px',
        ])->andReturn('<img src="large.jpg">');
        Functions\expect('wp_get_attachment_image')->once()->with(42, 'doip-moment-thumb', false, [
            'alt' => 'Tile',
            'loading' => 'lazy',
            'decoding' => 'async',
            'sizes' => '(max-width: 640px) 33vw, 200px',
        ])->andReturn('<img src="tile.jpg">');

        self::assertSame('<img src="large.jpg">', Media::renderHeroImage('a.jpg', 'Hero'));
        self::assertSame('<img src="tile.jpg">', Media::renderMomentTileImage([
            'src' => 'a.jpg', 'thumb' => 'a.jpg', 'alt' => 'Tile',
        ], 3));
    }

    public function testHeroFallbackCachesMissUntilFlush(): void
    {
        Functions\expect('attachment_url_to_postid')->twice()->with('b.jpg')->andReturn(0, 8);
        Functions\expect('wp_get_attachment_image')->once()->andReturn('');
        $expected = '<img class="doip-hero__image" src="b.jpg" alt="A &amp; B" loading="eager" decoding="async" fetchpriority="high" />';
        self::assertSame($expected, Media::renderHeroImage('b.jpg', 'A & B'));
        self::assertSame($expected, Media::renderHeroImage('b.jpg', 'A & B'));
        Media::flushCache();
        self::assertSame($expected, Media::renderHeroImage('b.jpg', 'A & B'));
    }

    public function testDistinctThumbnailBypassesLookup(): void
    {
        Functions\expect('attachment_url_to_postid')->never();
        self::assertSame(
            '<img src="small.jpg" alt="" loading="lazy" decoding="async" width="320" height="200" />',
            Media::renderMomentTileImage(['src' => 'a.jpg', 'thumb' => 'small.jpg', 'w' => 320, 'h' => 200], 1)
        );
    }
}
