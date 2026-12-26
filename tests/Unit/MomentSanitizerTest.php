<?php

declare(strict_types=1);

namespace Doip\Theme\Tests\Unit;

use Brain\Monkey;
use Brain\Monkey\Functions;
use Doip\Theme\PostType\Moment;
use PHPUnit\Framework\TestCase;

final class MomentSanitizerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Monkey\setUp();
        Functions\when('esc_url_raw')->returnArg();
        Functions\when('sanitize_text_field')->returnArg();
    }

    protected function tearDown(): void
    {
        Monkey\tearDown();
        parent::tearDown();
    }

    public function testGallerySkipsItemsWithoutSrc(): void
    {
        $result = Moment::sanitizeGallery([
            ['src' => 'https://cdn.example.test/a.jpg', 'alt' => 'A', 'w' => 1200, 'h' => 800],
            ['src' => '', 'alt' => 'Empty'],
            ['thumb' => 'https://cdn.example.test/b.jpg'], // missing src
        ]);

        self::assertCount(1, $result);
        self::assertSame('https://cdn.example.test/a.jpg', $result[0]['src']);
        self::assertSame(1200, $result[0]['w']);
    }

    public function testGalleryDefaultsThumbToSrc(): void
    {
        $result = Moment::sanitizeGallery([
            ['src' => 'https://cdn.example.test/c.jpg'],
        ]);

        self::assertSame('https://cdn.example.test/c.jpg', $result[0]['thumb']);
    }

    public function testFormatFallsBackToText(): void
    {
        self::assertSame('text', Moment::sanitizeFormat('nonsense'));
        self::assertSame('image', Moment::sanitizeFormat('IMAGE'));
        self::assertSame('text', Moment::sanitizeFormat(null));
    }
}
