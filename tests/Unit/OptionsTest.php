<?php

declare(strict_types=1);

namespace Doip\Theme\Tests\Unit;

use Brain\Monkey;
use Brain\Monkey\Functions;
use Doip\Theme\Support\Options;
use PHPUnit\Framework\TestCase;

final class OptionsTest extends TestCase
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

    public function testReturnsDefaultWhenMissing(): void
    {
        Functions\when('get_option')->justReturn([]);

        self::assertSame('fallback', Options::get('general.nonexistent', 'fallback'));
    }

    public function testDotNotationTraversesNestedArray(): void
    {
        Functions\when('get_option')->justReturn([
            'general' => ['gravatar_source' => 'cravatar'],
            'music'   => ['enabled' => true],
        ]);

        self::assertSame('cravatar', Options::get('general.gravatar_source'));
        self::assertTrue(Options::get('music.enabled'));
    }

    public function testReturnsNullDefaultForMissingSection(): void
    {
        Functions\when('get_option')->justReturn([]);

        self::assertNull(Options::get('missing.key'));
    }

    public function testUpdateCachesFreshValues(): void
    {
        $stored = ['general' => ['gravatar_source' => 'official']];
        Functions\when('get_option')->alias(static function () use (&$stored) {
            return $stored;
        });
        Functions\when('update_option')->alias(static function ($key, $value) use (&$stored) {
            $stored = $value;
            return true;
        });

        $result = Options::update(['general' => ['gravatar_source' => 'cravatar']]);

        self::assertTrue($result);
        self::assertSame('cravatar', Options::get('general.gravatar_source'));
    }
}
