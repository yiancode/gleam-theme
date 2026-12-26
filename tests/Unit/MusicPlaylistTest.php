<?php

declare(strict_types=1);

namespace Doip\Theme\Tests\Unit;

use Doip\Theme\Rest\MusicApi;
use PHPUnit\Framework\TestCase;

final class MusicPlaylistTest extends TestCase
{
    public function testDropsUnplayableRowsAndMapsCover(): void
    {
        $tracks = MusicApi::normalizeTracks([
            ['name' => '晴天', 'artist' => '周杰伦', 'url' => 'https://music.example/a.mp3', 'pic' => 'https://img.example/a.jpg'],
            ['title' => 'VIP', 'artist' => 'nobody', 'url' => ''],
            ['name' => 'bad', 'url' => 'javascript:alert(1)'],
            'nope',
            ['name' => '夜曲', 'artist' => '周杰伦', 'url' => 'https://music.example/b.mp3', 'cover' => 'https://img.example/b.jpg'],
        ]);

        self::assertCount(2, $tracks);
        self::assertSame('晴天', $tracks[0]['name']);
        self::assertSame('https://img.example/a.jpg', $tracks[0]['cover']);
        self::assertSame('夜曲', $tracks[1]['name']);
        self::assertSame('https://img.example/b.jpg', $tracks[1]['cover']);
    }

    public function testNonArrayBecomesEmpty(): void
    {
        self::assertSame([], MusicApi::normalizeTracks('nope'));
    }
}
