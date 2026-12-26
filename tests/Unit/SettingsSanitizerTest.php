<?php

declare(strict_types=1);

namespace Doip\Theme\Tests\Unit;

use Brain\Monkey;
use Brain\Monkey\Functions;
use Doip\Theme\Admin\SettingsPage;
use Doip\Theme\Support\Options;
use PHPUnit\Framework\TestCase;

final class SettingsSanitizerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Monkey\setUp();
        Options::flush();

        Functions\when('sanitize_text_field')->returnArg();
        Functions\when('sanitize_hex_color')->alias(static function ($v) {
            if (! is_string($v)) {
                return null;
            }
            return preg_match('/^#(?:[0-9a-f]{3}|[0-9a-f]{6})$/i', $v) === 1 ? $v : null;
        });
        Functions\when('esc_url_raw')->returnArg();
        Functions\when('wp_kses_post')->returnArg();
        Functions\when('get_option')->justReturn([]);
    }

    protected function tearDown(): void
    {
        Options::flush();
        Monkey\tearDown();
        parent::tearDown();
    }

    public function testCheckboxStoredAsBool(): void
    {
        $clean = SettingsPage::sanitize([
            'music' => ['enabled' => '1'],
        ]);

        self::assertTrue($clean['music']['enabled']);
    }

    public function testNumberCoercedToInt(): void
    {
        $clean = SettingsPage::sanitize([
            'moment' => ['min_length' => '12abc'],
        ]);

        self::assertSame(12, $clean['moment']['min_length']);
    }

    public function testInvalidColorDroppedToEmpty(): void
    {
        $clean = SettingsPage::sanitize([
            'appearance' => ['accent_color' => 'not-a-color'],
        ]);

        self::assertSame('', $clean['appearance']['accent_color']);
    }

    public function testValidHexColorPreserved(): void
    {
        $clean = SettingsPage::sanitize([
            'appearance' => ['accent_color' => '#abcdef'],
        ]);

        self::assertSame('#abcdef', $clean['appearance']['accent_color']);
    }

    public function testUnknownSectionIgnored(): void
    {
        $clean = SettingsPage::sanitize([
            'unknown_section' => ['key' => 'value'],
        ]);

        self::assertArrayNotHasKey('unknown_section', $clean);
    }
}
