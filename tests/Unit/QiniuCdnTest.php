<?php

declare(strict_types=1);

namespace Doip\Theme\Tests\Unit;

use Brain\Monkey;
use Brain\Monkey\Functions;
use Doip\Theme\Integration\QiniuCdn;
use Doip\Theme\Support\Options;
use PHPUnit\Framework\TestCase;

final class QiniuCdnTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Monkey\setUp();
        Options::flush();
        Functions\when('get_option')->justReturn([
            'advanced' => [
                'qiniu_enabled' => true,
                'qiniu_domain'  => 'https://cdn.example.test',
                'qiniu_origin'  => 'https://example.test',
            ],
        ]);
        Functions\when('home_url')->justReturn('https://example.test');
        Functions\when('wp_parse_url')->alias(static function ($url, $component = -1) {
            $parts = parse_url($url);
            if ($component === PHP_URL_HOST) {
                return $parts['host'] ?? '';
            }
            return $parts;
        });
    }

    protected function tearDown(): void
    {
        Options::flush();
        Monkey\tearDown();
        parent::tearDown();
    }

    public function testAttachmentUrlSwapsHostPreservingPath(): void
    {
        $result = QiniuCdn::rewriteAttachmentUrl('https://example.test/wp-content/uploads/2026/04/photo.jpg');
        self::assertSame('https://cdn.example.test/wp-content/uploads/2026/04/photo.jpg', $result);
    }

    public function testContentUrlsGetRewrittenInHtml(): void
    {
        $html = '<p>See <img src="https://example.test/wp-content/uploads/a.jpg"> and <a href="https://external.example/x.jpg">ext</a></p>';
        $out = QiniuCdn::rewriteContentUrls($html);
        self::assertStringContainsString('https://cdn.example.test/wp-content/uploads/a.jpg', $out);
        self::assertStringContainsString('https://external.example/x.jpg', $out);
    }

    public function testUploadDirBaseurlSwapped(): void
    {
        $uploads = [
            'baseurl' => 'https://example.test/wp-content/uploads',
            'url'     => 'https://example.test/wp-content/uploads/2026/04',
            'basedir' => '/var/www/wp-content/uploads',
        ];
        $swapped = QiniuCdn::rewriteUploadDir($uploads);
        self::assertSame('https://cdn.example.test/wp-content/uploads', $swapped['baseurl']);
        self::assertSame('https://cdn.example.test/wp-content/uploads/2026/04', $swapped['url']);
        self::assertSame('/var/www/wp-content/uploads', $swapped['basedir']);
    }

    public function testSrcsetSourcesAllRewritten(): void
    {
        $sources = [
            300 => ['url' => 'https://example.test/wp-content/uploads/a-300.jpg', 'descriptor' => 'w', 'value' => 300],
            600 => ['url' => 'https://example.test/wp-content/uploads/a-600.jpg', 'descriptor' => 'w', 'value' => 600],
        ];
        $out = QiniuCdn::rewriteSrcset($sources);
        self::assertIsArray($out);
        self::assertSame('https://cdn.example.test/wp-content/uploads/a-300.jpg', $out[300]['url']);
        self::assertSame('https://cdn.example.test/wp-content/uploads/a-600.jpg', $out[600]['url']);
    }
}
