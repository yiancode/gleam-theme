<?php

declare(strict_types=1);

namespace Doip\Theme\Integration;

use Doip\Theme\Support\FriendLinks;

/**
 * Maps a Pix `pix_options` array (and the social widget) onto Gleam's
 * `doip_settings` shape. Pure data: attachment IDs stay numeric unless the
 * caller passes a resolver.
 */
final class PixSettingsMap
{
    /**
     * @param array<string, mixed> $pix
     * @param array<string, mixed> $socialWidget one widget instance (the inner array, not the multiwidget wrapper)
     * @param callable(int): ?string|null $attachmentUrl
     * @return array<string, mixed>
     */
    public static function toSettings(array $pix, array $socialWidget = [], ?callable $attachmentUrl = null): array
    {
        $banner = self::media($pix['topbg_banner'] ?? '', $attachmentUrl);
        $avatar = self::text($pix['default_avatar'] ?? '');
        $logo   = self::text($pix['site_logo'] ?? '');
        $mobile = self::text($pix['mobile_logo'] ?? '');
        if ($mobile === '') {
            $mobile = self::text($pix['m_site_logo'] ?? '');
        }

        $settings = [
            'general' => [
                'favicon'         => self::text($pix['favicon'] ?? ''),
                'enable_pjax'     => self::flag($pix['site_pjax'] ?? false),
                'gravatar_source' => self::gravatar($pix['gravatar_source'] ?? ''),
                'nice_name'       => self::text($pix['nice_name'] ?? ''),
                'admin_des'       => self::text($pix['admin_des'] ?? ''),
                'avatar_type'     => self::text($pix['avatar_type'] ?? '') === 'custom' ? 'custom' : 'gravatar',
                'avatar_custom'   => $avatar,
            ],
            'header' => [
                'site_logo'        => $logo,
                'site_logo_mobile' => $mobile,
                'logo_height'      => self::positiveInt($pix['logo_height'] ?? 0, 42),
                'banner_image'     => $banner,
            ],
            'appearance' => [
                'home_post_type' => self::text($pix['home_post_type'] ?? '') === 'post' ? 'post' : 'moment',
                'layout_set'        => self::layout(self::text($pix['layout_set'] ?? '')),
            ],
            'footer' => [
                'friend_links' => self::friendLinksJson($pix['sfooter_info'] ?? []),
                'footer_icp'   => self::icpFromHtml(self::text($pix['footer_html'] ?? '')),
            ],
            'post' => [
                'enable_donate' => self::flag($pix['donate_on'] ?? false),
                'donate_des'    => self::text($pix['donate_des'] ?? ''),
                'donate_image'  => self::text($pix['donate_pic'] ?? ''),
            ],
            'social' => [
                'widget_title' => self::text($socialWidget['title'] ?? ''),
                'items'        => self::socialJson($socialWidget['admin_info'] ?? []),
            ],
        ];

        // A partial Pix export must not replace unrelated settings with defaults.
        $sources = [
            'enable_pjax' => 'site_pjax',
            'avatar_custom' => 'default_avatar',
            'site_logo_mobile' => array_key_exists('mobile_logo', $pix) ? 'mobile_logo' : 'm_site_logo',
            'banner_image' => 'topbg_banner',
            'friend_links' => 'sfooter_info',
            'footer_icp' => 'footer_html',
            'enable_donate' => 'donate_on',
            'donate_image' => 'donate_pic',
            'widget_title' => 'title',
            'items' => 'admin_info',
        ];
        foreach ($settings as $section => $values) {
            $input = $section === 'social' ? $socialWidget : $pix;
            foreach ($values as $key => $value) {
                if (! array_key_exists($sources[$key] ?? $key, $input)) {
                    unset($settings[$section][$key]);
                }
            }
        }
        return array_filter($settings);
    }

    /**
     * @param array<string, mixed> $stored multiwidget option (`{"2":{...},"_multiwidget":1}`)
     * @return array<string, mixed>
     */
    public static function firstSocialWidget(array $stored): array
    {
        foreach ($stored as $key => $value) {
            if ($key === '_multiwidget' || ! is_array($value)) {
                continue;
            }
            /** @var array<string, mixed> $value */
            return $value;
        }

        return [];
    }

    public static function layout(string $pixLayout): string
    {
        return match ($pixLayout) {
            'mod_single' => 'no-sidebar',
            'mod_double', 'mod_double_r' => 'right-sidebar',
            default => 'both-sidebar',
        };
    }

    public static function icpFromHtml(string $html): string
    {
        if (preg_match('/([\x{4e00}-\x{9fff}]ICP备\d+号(?:-\d+)?)/u', $html, $match) === 1) {
            return $match[1];
        }

        return '';
    }

    /**
     * @param mixed $raw
     */
    private static function friendLinksJson(mixed $raw): string
    {
        $items = FriendLinks::normalize($raw);
        $out = [];
        foreach ($items as $item) {
            $out[] = [
                'label'    => $item['label'],
                'url'      => $item['url'],
                'icon'     => $item['icon'],
                'open_new' => $item['openNew'],
            ];
        }

        $json = json_encode($out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return is_string($json) ? $json : '[]';
    }

    /**
     * @param mixed $raw
     */
    private static function socialJson(mixed $raw): string
    {
        if (! is_array($raw)) {
            return '[]';
        }
        $out = [];
        foreach ($raw as $item) {
            if (! is_array($item)) {
                continue;
            }
            $label = isset($item['ad_title']) && is_string($item['ad_title']) ? trim($item['ad_title']) : '';
            $icon  = isset($item['ad_icon']) && is_string($item['ad_icon']) ? trim($item['ad_icon']) : '';
            $link  = isset($item['ad_link']) && is_string($item['ad_link']) ? trim($item['ad_link']) : '';
            $qr    = isset($item['ad_qrcode']) && is_string($item['ad_qrcode']) ? trim($item['ad_qrcode']) : '';
            $bg    = isset($item['s_btn_bg']) && is_string($item['s_btn_bg']) ? trim($item['s_btn_bg']) : '';
            if ($label === '' && $icon === '' && $link === '' && $qr === '') {
                continue;
            }
            $out[] = [
                'label'    => $label,
                'icon'     => $icon,
                'link'     => $link,
                'qrcode'   => $qr,
                'bg'       => $bg,
                'open_new' => self::flag($item['ad_open_new'] ?? false),
            ];
        }
        $json = json_encode($out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return is_string($json) ? $json : '[]';
    }

    /**
     * @param callable(int): ?string|null $attachmentUrl
     */
    private static function media(mixed $value, ?callable $attachmentUrl): string
    {
        if (is_int($value) || (is_string($value) && ctype_digit($value))) {
            $id = (int) $value;
            if ($id > 0 && $attachmentUrl !== null) {
                $url = $attachmentUrl($id);
                return is_string($url) ? $url : '';
            }

            return '';
        }

        return is_string($value) ? trim($value) : '';
    }

    private static function text(mixed $value): string
    {
        return is_string($value) ? trim($value) : '';
    }

    private static function positiveInt(mixed $value, int $fallback): int
    {
        $n = is_numeric($value) ? (int) $value : 0;

        return $n > 0 ? $n : $fallback;
    }

    private static function flag(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }
        if (is_int($value) || is_float($value)) {
            return (int) $value === 1;
        }
        if (is_string($value)) {
            return in_array(strtolower(trim($value)), ['1', 'true', 'yes', 'on'], true);
        }

        return false;
    }

    private static function gravatar(mixed $value): string
    {
        $value = is_string($value) ? $value : '';

        return in_array($value, ['cravatar', 'loli', 'geekzu', 'official'], true) ? $value : 'cravatar';
    }
}
