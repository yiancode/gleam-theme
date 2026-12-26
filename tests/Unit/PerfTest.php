<?php

declare(strict_types=1);

namespace Doip\Theme\Tests\Unit;

use Doip\Theme\Integration\Perf;
use PHPUnit\Framework\TestCase;

final class PerfTest extends TestCase
{
    public function testRemovesTargetedSizesKeepingOthers(): void
    {
        $sizes = [
            'thumbnail'    => ['width' => 150, 'height' => 150, 'crop' => true],
            'medium'       => ['width' => 300, 'height' => 300, 'crop' => false],
            'medium_large' => ['width' => 768, 'height' => 0,   'crop' => false],
            'large'        => ['width' => 1024, 'height' => 1024, 'crop' => false],
            '1536x1536'    => ['width' => 1536, 'height' => 1536, 'crop' => false],
            '2048x2048'    => ['width' => 2048, 'height' => 2048, 'crop' => false],
            'doip-post-card' => ['width' => 960, 'height' => 540, 'crop' => true],
        ];
        $cleaned = Perf::removeExtraSizes($sizes);

        self::assertArrayHasKey('thumbnail', $cleaned);
        self::assertArrayHasKey('medium', $cleaned);
        self::assertArrayHasKey('large', $cleaned);
        self::assertArrayHasKey('doip-post-card', $cleaned);
        self::assertArrayNotHasKey('medium_large', $cleaned);
        self::assertArrayNotHasKey('1536x1536', $cleaned);
        self::assertArrayNotHasKey('2048x2048', $cleaned);
    }
}
