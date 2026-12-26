<?php

declare(strict_types=1);

namespace Doip\Theme\Support;

final class Avatar
{
    public const FALLBACK_OWNER_URL = DOIP_THEME_URI . '/assets/avatar.svg';

    private static function ownerId(): int
    {
        $id = (int) Options::get('general.owner_id', 0);
        if ($id > 0) {
            return $id;
        }

        $email = get_option('admin_email');

        return is_string($email) && $email !== '' ? self::userIdByEmail($email) : 0;
    }

    public static function register(): void
    {
        add_filter('pre_get_avatar_data', [self::class, 'filterOwnerAvatarData'], 20, 2);
        add_filter('get_avatar_url', [self::class, 'replaceHost'], 10, 1);
    }

    /**
     * @param array<string, mixed> $args
     * @return array<string, mixed>
     */
    public static function filterOwnerAvatarData(array $args, mixed $idOrEmail): array
    {
        $uid = 0;
        if (is_numeric($idOrEmail)) {
            $uid = (int) $idOrEmail;
        } elseif ($idOrEmail instanceof \WP_User) {
            $uid = (int) $idOrEmail->ID;
        } elseif ($idOrEmail instanceof \WP_Post) {
            $uid = (int) $idOrEmail->post_author;
        } elseif ($idOrEmail instanceof \WP_Comment) {
            $uid = (int) $idOrEmail->user_id;
            if ($uid === 0 && ! empty($idOrEmail->comment_author_email)) {
                $uid = self::userIdByEmail($idOrEmail->comment_author_email);
            }
        } elseif (is_object($idOrEmail) && isset($idOrEmail->user_id)) {
            $uid = (int) $idOrEmail->user_id;
        } elseif (is_string($idOrEmail) && is_email($idOrEmail)) {
            $uid = self::userIdByEmail($idOrEmail);
        }

        if ($uid <= 0 || $uid !== self::ownerId()) {
            return $args;
        }

        $customUrl = self::customOwnerUrl();
        if ($customUrl !== '') {
            $args['url'] = $customUrl;
            $args['found_avatar'] = true;
        }

        return $args;
    }

    private static function userIdByEmail(string $email): int
    {
        $user = get_user_by('email', $email);

        return $user ? (int) $user->ID : 0;
    }

    private static function customOwnerUrl(): string
    {
        if (Options::get('general.avatar_type', 'gravatar') !== 'custom') {
            return '';
        }

        $custom = Options::get('general.avatar_custom');

        return is_string($custom) ? self::httpUrl($custom) : '';
    }

    public static function siteOwnerUrl(int $size = 160): string
    {
        $size = $size > 0 ? $size : 160;
        $customUrl = self::customOwnerUrl();
        if ($customUrl !== '') {
            return $customUrl;
        }

        $owner = self::ownerId();
        if ($owner === 0) {
            return self::FALLBACK_OWNER_URL;
        }
        $resolved = get_avatar_url($owner, ['size' => $size]);
        if (is_string($resolved)) {
            $gravatar = self::httpUrl($resolved);
            if ($gravatar !== '') {
                return $gravatar;
            }
        }

        return self::FALLBACK_OWNER_URL;
    }

    private static function httpUrl(string $url): string
    {
        $url = trim($url);
        if ($url === '' || preg_match('/\s/', $url) === 1) {
            return '';
        }
        if (preg_match('#\Ahttps?://#i', $url) !== 1 || ! parse_url($url, PHP_URL_HOST)) {
            return '';
        }

        return $url;
    }

    public static function replaceHost(string $url): string
    {
        $source = Options::get('general.gravatar_source', 'local');
        if (! is_string($source) || ! preg_match('#^https?://([a-z0-9-]+\.)*gravatar\.com/avatar/#i', $url)) {
            return $url;
        }

        $map = [
            'cravatar' => 'cravatar.cn',
            'loli'     => 'gravatar.loli.net',
            'geekzu'   => 'sdn.geekzu.org',
            'official' => 'secure.gravatar.com',
        ];

        if (! isset($map[$source])) {
            return self::FALLBACK_OWNER_URL;
        }

        return (string) preg_replace(
            '#https?://(\w+\.)?gravatar\.com/avatar/#i',
            'https://' . $map[$source] . '/avatar/',
            $url
        );
    }
}
