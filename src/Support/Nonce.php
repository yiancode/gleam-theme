<?php

declare(strict_types=1);

namespace Doip\Theme\Support;

final class Nonce
{
    /**
     * Umbrella action used only for nonce tests that don't carry an action
     * context. Individual AJAX endpoints always use per-action nonces.
     */
    public const ACTION = 'doip_ajax';
    public const FIELD  = '_doip_nonce';

    /**
     * Every AJAX endpoint that ships with the theme. Keeping the list in one
     * place means Assets.php can emit matching per-action nonces for the
     * frontend, and BaseController can validate against the exact action the
     * request claims to target.
     *
     * @var array<int, string>
     */
    public const ACTIONS = [
        'doip_moment_push',
        'doip_moment_list',
        'doip_moment_like',
        'doip_moment_trash',
        'doip_upload_image',
        'doip_comment_submit',
        'doip_comment_list',
        'doip_robot_challenge',
        'doip_inbox_list',
        'doip_inbox_read',
        'doip_login',
        'doip_logout',
        'doip_music_playlist',
    ];

    public static function create(): string
    {
        return wp_create_nonce(self::ACTION);
    }

    public static function createFor(string $action): string
    {
        return wp_create_nonce(self::actionKey($action));
    }

    public static function verify(?string $nonce): bool
    {
        if ($nonce === null || $nonce === '') {
            return false;
        }

        return (bool) wp_verify_nonce($nonce, self::ACTION);
    }

    public static function verifyFor(string $action, ?string $nonce): bool
    {
        if ($nonce === null || $nonce === '') {
            return false;
        }

        return (bool) wp_verify_nonce($nonce, self::actionKey($action));
    }

    public static function verifyRequest(): bool
    {
        return self::verify(self::extractFromRequest());
    }

    public static function verifyRequestFor(string $action): bool
    {
        return self::verifyFor($action, self::extractFromRequest());
    }

    /**
     * @return array<string, string>
     */
    public static function mapForFrontend(): array
    {
        $map = [];
        foreach (self::ACTIONS as $action) {
            $map[$action] = self::createFor($action);
        }
        return $map;
    }

    private static function extractFromRequest(): ?string
    {
        $raw = $_REQUEST[self::FIELD] ?? null;
        return is_string($raw) ? sanitize_text_field(wp_unslash($raw)) : null;
    }

    private static function actionKey(string $action): string
    {
        return 'doip_ajax_' . $action;
    }
}
