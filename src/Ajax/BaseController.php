<?php

declare(strict_types=1);

namespace Doip\Theme\Ajax;

use Doip\Theme\Support\Nonce;

abstract class BaseController
{
    /**
     * Verify AJAX request against the given per-action nonce.
     *
     * `wp_send_json_error()` terminates the PHP process via wp_die(); PHPStan
     * knows this from the WordPress stubs, and call-sites therefore don't
     * need to `return` explicitly. Tests must mock the function to throw so
     * the call stack unwinds in the same way.
     */
    protected static function authorizeRequest(string $action): void
    {
        if (! Nonce::verifyRequestFor($action)) {
            wp_send_json_error(
                [
                    'message' => __('请求已过期，刷新后重试', 'doip'),
                    'code'    => 'nonce_expired',
                ],
                403
            );
        }
    }

    protected static function requireLogin(): void
    {
        if (! is_user_logged_in()) {
            wp_send_json_error(
                ['message' => __('请先登录', 'doip')],
                401
            );
        }
    }

    /**
     * Pull a string from $_POST, trimmed and unslashed.
     */
    protected static function postString(string $key, string $default = ''): string
    {
        if (! isset($_POST[$key])) {
            return $default;
        }
        $value = $_POST[$key];
        if (! is_string($value)) {
            return $default;
        }
        return trim((string) wp_unslash($value));
    }

    /**
     * Pull an int from $_POST.
     */
    protected static function postInt(string $key, int $default = 0): int
    {
        if (! isset($_POST[$key])) {
            return $default;
        }
        $value = $_POST[$key];
        if (is_int($value) || is_numeric($value)) {
            return (int) $value;
        }
        return $default;
    }

    /**
     * Pull an array from $_POST.
     *
     * @return array<int|string, mixed>
     */
    protected static function postArray(string $key): array
    {
        if (! isset($_POST[$key])) {
            return [];
        }
        $value = $_POST[$key];
        if (is_array($value)) {
            /** @var array<int|string, mixed> $unslashed */
            $unslashed = wp_unslash($value);
            return $unslashed;
        }
        if (is_string($value)) {
            $decoded = json_decode((string) wp_unslash($value), true);
            return is_array($decoded) ? $decoded : [];
        }
        return [];
    }
}
