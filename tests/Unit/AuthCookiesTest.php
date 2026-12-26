<?php

declare(strict_types=1);

namespace Doip\Theme\Tests\Unit;

use Brain\Monkey;
use Brain\Monkey\Functions;
use Doip\Theme\Support\AuthCookies;
use PHPUnit\Framework\TestCase;

final class AuthCookiesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Monkey\setUp();
        Functions\when('get_option')->justReturn('https://example.test');
        Functions\when('is_ssl')->justReturn(false);
    }

    protected function tearDown(): void
    {
        Monkey\tearDown();
        unset($_SERVER['HTTPS'], $_SERVER['HTTP_X_FORWARDED_PROTO'], $_SERVER['HTTP_X_FORWARDED_SSL']);
        parent::tearDown();
    }

    public function testCookieDomainIsStringWhenUnset(): void
    {
        self::assertSame('', AuthCookies::cookieDomain());
    }

    public function testFrontPathDefaultsToRoot(): void
    {
        self::assertSame('/', AuthCookies::frontCookiePath());
    }

    public function testCookieOptionsKeepAStringDomain(): void
    {
        $options = AuthCookies::cookieOptions(0, '/', true);

        self::assertSame('', $options['domain']);
        self::assertSame('/', $options['path']);
        self::assertTrue($options['secure']);
        self::assertTrue($options['httponly']);
        self::assertSame('Lax', $options['samesite']);
        self::assertSame(0, $options['expires']);
    }

    public function testForwardedHttpsFillsServerHttps(): void
    {
        unset($_SERVER['HTTPS']);
        $_SERVER['HTTP_X_FORWARDED_PROTO'] = 'https, http';

        AuthCookies::honorForwardedHttps();

        self::assertSame('on', $_SERVER['HTTPS']);
        self::assertTrue(AuthCookies::browserIsHttps());
    }

    public function testPlainHttpIsNotTreatedAsSecure(): void
    {
        unset($_SERVER['HTTPS'], $_SERVER['HTTP_X_FORWARDED_PROTO']);

        self::assertFalse(AuthCookies::browserIsHttps());
    }
}
