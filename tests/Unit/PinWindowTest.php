<?php

declare(strict_types=1);

namespace Doip\Theme\Tests\Unit;

use Doip\Theme\Support\Pin;
use PHPUnit\Framework\TestCase;

final class PinWindowTest extends TestCase
{
    public function testFirstPageMixesPinnedAndNormal(): void
    {
        $window = Pin::window(3, 1, 10);

        self::assertSame(0, $window['pinnedOffset']);
        self::assertSame(3, $window['pinnedTake']);
        self::assertSame(0, $window['normalOffset']);
        self::assertSame(7, $window['normalTake']);
    }

    public function testLaterPageSkipsPinnedAlreadyShown(): void
    {
        $window = Pin::window(3, 2, 10);

        self::assertSame(0, $window['pinnedTake']);
        self::assertSame(7, $window['normalOffset']);
        self::assertSame(10, $window['normalTake']);
    }

    public function testPinnedOverflowContinuesOnTheNextPage(): void
    {
        $window = Pin::window(12, 2, 10);

        self::assertSame(10, $window['pinnedOffset']);
        self::assertSame(2, $window['pinnedTake']);
        self::assertSame(0, $window['normalOffset']);
        self::assertSame(8, $window['normalTake']);
    }

    public function testPageAndPerPageAreClamped(): void
    {
        $window = Pin::window(0, 0, 0);

        self::assertSame(0, $window['pinnedTake']);
        self::assertSame(0, $window['normalOffset']);
        self::assertSame(1, $window['normalTake']);
    }
}
