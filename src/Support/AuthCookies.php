<?php

declare(strict_types=1);

namespace Doip\Theme\Support;

/**
 * Front-end auth cookies.
 *
 * WordPress puts the secure auth cookie on `/wp-admin` only. The front page
 * learns who you are from `wordpress_logged_in_*` on `/`. That cookie has to
 * be host-only (COOKIE_DOMAIN is false on this site), Secure when the browser
 * is actually on HTTPS, and sent again after a full reload. PHP 8.4 rejects a
 * boolean domain in setcookie()'s options array, so this class always passes
 * a string.
 */
final class AuthCookies
{
    private static ?string $pendingValue = null;

    private static int $pendingExpire = 0;

    public static function register(): void
    {
        add_action('set_logged_in_cookie', [self::class, 'captureLoggedInCookie'], 10, 2);
        add_action('clear_auth_cookie', [self::class, 'clearFrontCookie']);
        add_action('send_headers', [self::class, 'sendNoStore']);
    }

    /**
     * nginx often terminates TLS and forgets to set HTTPS for PHP. When the
     * public home URL is HTTPS and a proxy says so, make is_ssl() true before
     * wp_signon() chooses the Secure flag.
     */
    public static function honorForwardedHttps(): void
    {
        $https = $_SERVER['HTTPS'] ?? '';
        if (is_string($https) && $https !== '' && strtolower($https) !== 'off') {
            return;
        }
        if (! self::forwardedHttps()) {
            return;
        }
        if (function_exists('get_option') && ! self::homeIsHttps()) {
            return;
        }
        $_SERVER['HTTPS'] = 'on';
    }

    public static function browserIsHttps(): bool
    {
        if (function_exists('is_ssl') && is_ssl()) {
            return true;
        }

        return self::forwardedHttps();
    }

    public static function homeIsHttps(): bool
    {
        if (! function_exists('get_option')) {
            return false;
        }
        $home = get_option('home');

        return is_string($home) && str_starts_with(strtolower($home), 'https://');
    }

    public static function cookieDomain(): string
    {
        if (! defined('COOKIE_DOMAIN')) {
            return '';
        }
        $domain = COOKIE_DOMAIN;

        return is_string($domain) ? $domain : '';
    }

    public static function frontCookiePath(): string
    {
        if (! defined('COOKIEPATH')) {
            return '/';
        }
        $path = COOKIEPATH;
        if (! is_string($path) || $path === '' || $path === '//') {
            return '/';
        }

        return $path;
    }

    /**
     * @return array{expires: int, path: string, domain: string, secure: bool, httponly: bool, samesite: 'Lax'}
     */
    public static function cookieOptions(int $expires, string $path, bool $secure): array
    {
        return [
            'expires'  => $expires,
            'path'     => $path === '' ? '/' : $path,
            'domain'   => self::cookieDomain(),
            'secure'   => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ];
    }

    public static function captureLoggedInCookie(mixed $cookie, mixed $expire): void
    {
        if (! is_string($cookie) || $cookie === '') {
            return;
        }
        self::$pendingValue = $cookie;
        self::$pendingExpire = is_int($expire) ? $expire : (is_numeric($expire) ? (int) $expire : 0);
    }

    /**
     * Re-send the logged-in cookie on `/` after wp_signon(), so it wins over a
     * core cookie whose path was not the front of the site.
     */
    public static function flushFrontCookie(): void
    {
        if (self::$pendingValue === null || ! defined('LOGGED_IN_COOKIE')) {
            return;
        }
        $secure = self::browserIsHttps();
        self::emit(LOGGED_IN_COOKIE, self::$pendingValue, self::$pendingExpire, '/', $secure);
        $path = self::frontCookiePath();
        if ($path !== '/') {
            self::emit(LOGGED_IN_COOKIE, self::$pendingValue, self::$pendingExpire, $path, $secure);
        }
    }

    public static function clearFrontCookie(): void
    {
        if (! defined('LOGGED_IN_COOKIE')) {
            return;
        }
        $past = time() - (defined('YEAR_IN_SECONDS') ? (int) YEAR_IN_SECONDS : 31536000);
        $secure = self::browserIsHttps();
        self::emit(LOGGED_IN_COOKIE, ' ', $past, '/', $secure);
        $path = self::frontCookiePath();
        if ($path !== '/') {
            self::emit(LOGGED_IN_COOKIE, ' ', $past, $path, $secure);
        }
    }

    public static function sendNoStore(): void
    {
        if (is_admin() || wp_doing_ajax() || wp_doing_cron()) {
            return;
        }
        if (defined('REST_REQUEST') && REST_REQUEST) {
            return;
        }
        header('Cache-Control: private, no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        header('Vary: Cookie', false);
    }

    private static function forwardedHttps(): bool
    {
        $proto = $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '';
        if (is_string($proto)) {
            $first = strtolower(trim(explode(',', $proto)[0]));
            if ($first === 'https') {
                return true;
            }
        }
        $ssl = $_SERVER['HTTP_X_FORWARDED_SSL'] ?? '';

        return is_string($ssl) && strtolower($ssl) === 'on';
    }

    private static function emit(string $name, string $value, int $expires, string $path, bool $secure): void
    {
        if (headers_sent()) {
            return;
        }
        setcookie($name, $value, self::cookieOptions($expires, $path, $secure));
    }
}
