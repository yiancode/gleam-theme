<?php

declare(strict_types=1);

namespace Doip\Theme\Tests\Unit;

use Brain\Monkey;
use Brain\Monkey\Functions;
use Doip\Theme\Integration\SeoMeta;
use PHPUnit\Framework\TestCase;

final class SeoMetaTitleTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Monkey\setUp();
    }

    protected function tearDown(): void
    {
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
}
