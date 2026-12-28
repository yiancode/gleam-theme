<?php

declare(strict_types=1);

namespace Doip\Theme\Tests\Unit;

use Brain\Monkey;
use Brain\Monkey\Functions;
use Doip\Theme\Integration\QiniuCdn;
use Doip\Theme\Support\Options;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class QiniuCdnTest extends TestCase
{
    private string $origin = 'https://example.test';
    private string $home = 'https://example.test';
    private string $domain = 'https://cdn.example.test';
    private bool $enabled = true;

    protected function setUp(): void
    {
        parent::setUp();
        Monkey\setUp();
        Options::flush();
        Functions\when('get_option')->alias(fn () => [
            'advanced' => [
                'qiniu_enabled' => $this->enabled,
                'qiniu_domain' => $this->domain,
                'qiniu_origin' => $this->origin,
            ],
        ]);
        Functions\when('home_url')->alias(fn () => $this->home);
        Functions\when('wp_parse_url')->alias('parse_url');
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

    /** @return iterable<string, array{string, string, string, string}> */
    public static function mediaCases(): iterable
    {
        $root = 'https://example.test';
        $cdn = 'https://cdn.example.test';
        yield 'home subdirectory' => ["$root/blog", '', "$root/blog", "$cdn/blog"];
        yield 'explicit subdirectory' => [$root, "$root/wp/site/", "$root/wp/site", "$cdn/wp/site"];
        yield 'bare host' => [$root, ' EXAMPLE.test ', $root, $cdn];
        yield 'bare host inherits home path' => ["$root/blog/", 'example.test', "$root/blog", "$cdn/blog"];
        yield 'nonstandard port' => ["$root:8443", "$root:8443", "$root:8443", $cdn];
        yield 'host with port and path' => [$root, 'example.test:8443/wp', "$root:8443/wp", "$cdn/wp"];
        yield 'protocol-relative source' => [$root, $root, '//example.test', $cdn];
        yield 'legacy http' => [$root, $root, 'http://Example.Test', $cdn];
        yield 'default https port' => [$root, $root, "$root:443", $cdn];
        yield 'explicit standard https port' => [$root, "$root:443", $root, $cdn];
        yield 'explicit standard http port' => [$root, 'http://example.test:80', 'http://example.test', $cdn];
        yield 'bare host inherits home port' => ["$root:8443/blog", 'example.test', "$root:8443/blog", "$cdn/blog"];
        yield 'bare host ignores other port' => ["$root:8443/blog", 'example.test', "$root/blog", "$root/blog"];
        yield 'custom origin ignores home port' => ["$root:8443", 'media.test', 'https://media.test', $cdn];
        yield 'external domain' => [$root, $root, 'https://images.test', 'https://images.test'];
        yield 'different port' => [$root, $root, "$root:9443", "$root:9443"];
        yield 'missing port' => [$root, "$root:8443", $root, $root];
        yield 'different site' => ["$root/blog", '', "$root/blog2", "$root/blog2"];
        yield 'host suffix' => [$root, $root, "$root.other.test", "$root.other.test"];
        yield 'credentials' => [$root, $root, 'https://user@example.test', 'https://user@example.test'];
        yield 'already rewritten' => [$root, $root, $cdn, $cdn];
        yield 'invalid source' => [$root, 'https://', $root, $root];
    }

    #[DataProvider('mediaCases')]
    public function testAllFiltersAgreeOnSourceAndPreserveSuffix(
        string $home,
        string $origin,
        string $source,
        string $target
    ): void {
        $this->home = $home;
        $this->origin = $origin;
        $base = '/wp-content/uploads';
        $suffix = $base . '/2026/08/qa%20photo.jpg?size=small&v=2#crop';
        $url = $source . $suffix;
        $expected = $target . $suffix;

        self::assertSame('<img src="' . $expected . '">', QiniuCdn::rewriteContentUrls('<img src="' . $url . '">'));
        self::assertSame($expected, QiniuCdn::rewriteAttachmentUrl($url));
        self::assertSame(
            [640 => ['url' => $expected, 'descriptor' => 'w', 'value' => 640]],
            QiniuCdn::rewriteSrcset([640 => ['url' => $url, 'descriptor' => 'w', 'value' => 640]])
        );
        self::assertSame(
            ['url' => $target . $base . '/2026', 'baseurl' => $target . $base, 'path' => '/tmp/media'],
            QiniuCdn::rewriteUploadDir(['url' => $source . $base . '/2026', 'baseurl' => $source . $base, 'path' => '/tmp/media'])
        );
    }

    public function testMixedContentLeavesOtherPathsAndNestedLinksIntact(): void
    {
        $this->domain = 'cdn.example.test:9443/cache/';
        $local = 'https://example.test/wp-content/uploads/a.jpg?x=1&amp;y=2#focus';
        $cdn = 'https://cdn.example.test:9443/cache/wp-content/uploads/a.jpg?x=1&amp;y=2#focus';
        $other = 'https://other.test/wp-content/uploads/b.jpg';
        $keep = '<a href="https://other.test/?next=' . $local . '">link</a>'
            . '<img src="https://example.test/wp-content/uploads-old/a.jpg">'
            . '<a href="https://example.test/wp-content/themes/a.css">theme</a>';
        $html = $keep . "<img src='$local' srcset=\"$local 1x, $other 2x\">";
        $expected = $keep . "<img src='$cdn' srcset=\"$cdn 1x, $other 2x\">";
        self::assertSame($expected, QiniuCdn::rewriteContentUrls($html));
        self::assertSame($expected, QiniuCdn::rewriteContentUrls($expected));
    }

    public function testWordPressCanFilterTheSameCdnUrlMoreThanOnce(): void
    {
        $this->domain = 'example.test/cache/';
        $dir = QiniuCdn::rewriteUploadDir(['baseurl' => 'https://example.test/wp-content/uploads']);
        $url = $dir['baseurl'] . '/img.jpg';
        self::assertSame('https://example.test/cache/wp-content/uploads/img.jpg', $url);
        self::assertSame($url, QiniuCdn::rewriteAttachmentUrl($url));
        self::assertSame([['url' => $url]], QiniuCdn::rewriteSrcset([['url' => $url]]));
        self::assertSame($url, QiniuCdn::rewriteContentUrls($url));
    }

    public function testMediaHooksKeepCustomUploadPathsButContentSkipsNonMediaPaths(): void
    {
        $url = 'https://example.test/media/a.jpg';
        self::assertSame('https://cdn.example.test/media/a.jpg', QiniuCdn::rewriteAttachmentUrl($url));
        self::assertSame($url, QiniuCdn::rewriteContentUrls($url));
        foreach (['/wp-content/uploads/a.jpg', 'data:image/png;base64,AA==', 'ftp://example.test/wp-content/uploads/a.jpg'] as $other) {
            self::assertSame($other, QiniuCdn::rewriteContentUrls($other));
            self::assertSame($other, QiniuCdn::rewriteAttachmentUrl($other));
        }
    }

    public function testInvalidCdnOrDisabledIntegrationLeavesOriginalsUntouched(): void
    {
        $url = 'https://example.test/wp-content/uploads/a.jpg';
        foreach (['', ' ', 'ftp://cdn.test', 'https://user@cdn.test', 'cdn.test?bad=1', 'cdn.test:81x', 'cdn.test" bad'] as $invalid) {
            $this->domain = $invalid;
            Options::flush();
            self::assertSame($url, QiniuCdn::rewriteContentUrls($url));
            self::assertSame($url, QiniuCdn::rewriteAttachmentUrl($url));
        }
        $this->domain = 'cdn.example.test';
        $this->enabled = false;
        Options::flush();
        self::assertSame($url, QiniuCdn::rewriteContentUrls($url));
        self::assertSame($url, QiniuCdn::rewriteAttachmentUrl($url));
        self::assertFalse(QiniuCdn::rewriteSrcset(false));
    }
}
