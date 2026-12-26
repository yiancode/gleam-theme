<?php

declare(strict_types=1);

namespace Doip\Theme\Ajax;

use Doip\Theme\Support\Nonce;

/**
 * Issues a fresh nonce map for the current cookie.
 *
 * Deliberately does not check the previous nonce: the caller is here because
 * that token is already stale (logged in from another tab, bfcache, tick
 * rollover). The response is readable only by the same origin.
 */
final class NonceController
{
    public const ACTION = 'doip_nonce_refresh';

    public static function refresh(): void
    {
        wp_send_json_success([
            'nonce'  => Nonce::create(),
            'nonces' => Nonce::mapForFrontend(),
        ]);
    }
}
