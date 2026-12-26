<?php

declare(strict_types=1);

namespace Doip\Theme\Tests\Unit;

use Brain\Monkey;
use Brain\Monkey\Functions;
use Doip\Theme\Admin\Sections\AppearanceSection;
use Doip\Theme\Admin\Sections\GeneralSection;
use Doip\Theme\Admin\Sections\MusicSection;
use Doip\Theme\Support\Options;
use Doip\Theme\Support\Presentation;
use PHPUnit\Framework\TestCase;

final class PresentationTest extends TestCase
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

    public function testFreshInstallUsesJayspaceDefaults(): void
    {
        Functions\when('get_option')->justReturn([]);

        self::assertSame('dark', Presentation::themeMode());
        self::assertSame('both-sidebar', Presentation::layout());
        self::assertSame('classic', Presentation::style());
        self::assertSame('normal', Presentation::width());
        self::assertTrue(Presentation::pjaxEnabled());
    }

    public function testStoredChoicesOverrideDefaults(): void
    {
        Functions\when('get_option')->justReturn([
            'appearance' => [
                'default_dark_mode' => 'off',
                'layout_set'        => 'no-sidebar',
                'layout_width'      => 'wide',
                'theme_set'         => 'flat',
            ],
            'general' => ['enable_pjax' => false],
        ]);

        self::assertSame('light', Presentation::themeMode());
        self::assertSame('no-sidebar', Presentation::layout());
        self::assertSame('flat', Presentation::style());
        self::assertSame('wide', Presentation::width());
        self::assertFalse(Presentation::pjaxEnabled());
    }

    public function testInvalidValuesFallBack(): void
    {
        Functions\when('get_option')->justReturn([
            'appearance' => [
                'default_dark_mode' => 'sometimes',
                'layout_set'        => 'diagonal',
                'theme_set'         => 'neon',
            ],
            'general' => ['enable_pjax' => '0'],
        ]);

        self::assertSame('dark', Presentation::themeMode());
        self::assertSame('both-sidebar', Presentation::layout());
        self::assertSame('classic', Presentation::style());
        self::assertFalse(Presentation::pjaxEnabled());
    }

    public function testAdminFieldDefaultsMatchFrontend(): void
    {
        $appearance = (new AppearanceSection())->fields();
        $general    = (new GeneralSection())->fields();
        $music      = (new MusicSection())->fields();

        self::assertSame('on', $this->field($appearance, 'default_dark_mode')['default'] ?? null);
        self::assertSame('both-sidebar', $this->field($appearance, 'layout_set')['default'] ?? null);
        self::assertSame('#22bb6d', $this->field($appearance, 'accent_color')['default'] ?? null);
        self::assertTrue($this->field($general, 'enable_pjax')['default'] ?? null);
        self::assertFalse($this->field($music, 'enabled')['default'] ?? null);
    }

    public function testOnAliasIsDark(): void
    {
        Functions\when('get_option')->justReturn([
            'appearance' => ['default_dark_mode' => 'on'],
        ]);

        self::assertSame('dark', Presentation::themeMode());
    }

    public function testLightAliasIsLight(): void
    {
        Functions\when('get_option')->justReturn([
            'appearance' => ['default_dark_mode' => 'light'],
        ]);

        self::assertSame('light', Presentation::themeMode());
    }

    /**
     * @param array<int, array<string, mixed>> $fields
     * @return array<string, mixed>
     */
    private function field(array $fields, string $key): array
    {
        foreach ($fields as $field) {
            if (($field['key'] ?? null) === $key) {
                return $field;
            }
        }

        self::fail('Missing field ' . $key);
    }
}
