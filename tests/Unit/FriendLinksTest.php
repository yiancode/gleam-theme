<?php

declare(strict_types=1);

namespace Doip\Theme\Tests\Unit;

use Doip\Theme\Support\FriendLinks;
use PHPUnit\Framework\TestCase;

final class FriendLinksTest extends TestCase
{
    public function testPixRowsTrimUrlsAndFlagImages(): void
    {
        $items = FriendLinks::normalize([
            [
                'sf_title' => '关于我',
                'sf_link' => 'https://example.test/about',
                'sf_img' => 'https://example.com/a.jpg',
                'sf_open_new' => '1',
            ],
            [
                'sf_title' => '链接我',
                'sf_link' => 'https://www.example.test/wp-content/uploads/2025/08/微信.jpg',
                'sf_img' => 'https://example.com/icon.png',
                'sf_open_new' => '1',
            ],
            [
                'sf_title' => '拾光测试站 · 交流',
                'sf_link' => ' https://community.example.test/join',
                'sf_img' => 'https://example.com/zs.png',
                'sf_open_new' => '1',
            ],
        ]);

        self::assertCount(3, $items);
        self::assertFalse($items[0]['image']);
        self::assertTrue($items[0]['openNew']);
        self::assertSame('https://example.test/about', $items[0]['url']);

        self::assertTrue($items[1]['image']);
        self::assertSame('https://www.example.test/wp-content/uploads/2025/08/微信.jpg', $items[1]['url']);

        self::assertFalse($items[2]['image']);
        self::assertSame('https://community.example.test/join', $items[2]['url']);
    }

    public function testQueryStringDoesNotHideTheExtension(): void
    {
        self::assertTrue(FriendLinks::isImageUrl('https://cdn.example/qr.png?size=200'));
        self::assertFalse(FriendLinks::isImageUrl('https://community.example.test/join'));
    }
}
