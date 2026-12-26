<?php

declare(strict_types=1);

namespace Doip\Theme\Tests\Unit;

use Doip\Theme\PostType\Moment;
use PHPUnit\Framework\TestCase;

final class MomentPublicLabelTest extends TestCase
{
    public function testPublicArchiveTitleUsesMomentLabel(): void
    {
        self::assertSame('动态', Moment::publicLabel());
        self::assertSame('动态', Moment::filterArchiveTitle('片刻', Moment::SLUG));
    }

    public function testOtherPostTypesKeepTheirArchiveTitle(): void
    {
        self::assertSame('文章', Moment::filterArchiveTitle('文章', 'post'));
    }
}
