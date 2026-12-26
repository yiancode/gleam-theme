<?php

declare(strict_types=1);

namespace Doip\Theme\Tests\Unit;

use Doip\Theme\Support\Inbox;
use PHPUnit\Framework\TestCase;

final class InboxReadTest extends TestCase
{
    public function testFreshCommentIsUnread(): void
    {
        self::assertTrue(Inbox::isUnread(200, 9, 100, []));
    }

    public function testWatermarkMarksOlderCommentsRead(): void
    {
        self::assertFalse(Inbox::isUnread(80, 9, 100, []));
    }

    public function testExplicitIdWinsOverANewerTimestamp(): void
    {
        self::assertFalse(Inbox::isUnread(500, 9, 100, [9, 4]));
    }

    public function testZeroWatermarkDoesNotHideComments(): void
    {
        self::assertTrue(Inbox::isUnread(10, 3, 0, []));
    }
}
