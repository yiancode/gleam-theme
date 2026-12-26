<?php

declare(strict_types=1);

namespace Doip\Theme\Tests\Unit;

use Brain\Monkey;
use Brain\Monkey\Functions;
use Doip\Theme\Support\Footer;
use PHPUnit\Framework\TestCase;

final class FooterIcpTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Monkey\setUp();
        Functions\when('wp_strip_all_tags')->alias(static function (string $value): string {
            $stripped = preg_replace('@<(script|style)[^>]*?>.*?</\\1>@si', '', $value);
            return strip_tags(is_string($stripped) ? $stripped : $value);
        });
        Functions\when('esc_url')->returnArg();
        Functions\when('esc_html')->alias(
            static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8')
        );
    }

    protected function tearDown(): void
    {
        Monkey\tearDown();
        parent::tearDown();
    }

    public function testIcpNumberBecomesMiiTLink(): void
    {
        $html = Footer::icpMarkup('桂ICP备0000000001号-2');

        self::assertStringContainsString('href="' . Footer::ICP_URL . '"', $html);
        self::assertStringContainsString('桂ICP备0000000001号-2', $html);
        self::assertStringContainsString('target="_blank"', $html);
        self::assertStringContainsString('rel="noopener noreferrer"', $html);
    }

    public function testPastedMarkupIsReducedToText(): void
    {
        $html = Footer::icpMarkup('<a href="https://evil.example"><script>alert(1)</script>桂ICP备1号</a>');

        self::assertStringNotContainsString('<script', $html);
        self::assertStringNotContainsString('alert(1)', $html);
        self::assertStringNotContainsString('evil.example', $html);
        self::assertStringContainsString('桂ICP备1号', $html);
        self::assertStringContainsString(Footer::ICP_URL, $html);
    }

    public function testBlankIcpRendersNothing(): void
    {
        self::assertSame('', Footer::icpMarkup('   '));
        self::assertSame('', Footer::icpMarkup('<br>'));
    }
}
