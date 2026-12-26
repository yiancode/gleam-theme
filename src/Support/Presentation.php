<?php

declare(strict_types=1);

namespace Doip\Theme\Support;

/**
 * Resolves the appearance options that the front end actually paints.
 *
 * Field defaults in the settings screens are not stored until an admin saves,
 * so every reader must apply the same fallback here.
 */
final class Presentation
{
    /** @var list<string> */
    public const LAYOUTS = [
        'left-sidebar',
        'right-sidebar',
        'both-sidebar',
        'no-sidebar',
        'wide-content',
    ];

    /** @var list<string> */
    public const STYLES = ['classic', 'flat', 'magazine'];

    /** @var list<string> */
    public const WIDTHS = ['narrow', 'normal', 'wide'];

    /**
     * Theme mode consumed by the inline boot script and DoipRuntime.
     * Admin values `on` / `off` are normalised to `dark` / `light`.
     */
    public static function themeMode(): string
    {
        $raw = Options::get('appearance.default_dark_mode', 'on');
        $raw = is_string($raw) ? $raw : 'on';

        return match ($raw) {
            'off', 'light' => 'light',
            'auto'         => 'auto',
            default        => 'dark',
        };
    }

    public static function layout(): string
    {
        $raw = Options::get('appearance.layout_set', 'both-sidebar');
        $raw = is_string($raw) ? $raw : '';

        return in_array($raw, self::LAYOUTS, true) ? $raw : 'both-sidebar';
    }

    public static function style(): string
    {
        $raw = Options::get('appearance.theme_set', 'classic');
        $raw = is_string($raw) ? $raw : '';

        return in_array($raw, self::STYLES, true) ? $raw : 'classic';
    }

    public static function width(): string
    {
        $raw = Options::get('appearance.layout_width', 'normal');
        $raw = is_string($raw) ? $raw : '';

        return in_array($raw, self::WIDTHS, true) ? $raw : 'normal';
    }

    public static function pjaxEnabled(): bool
    {
        $value = Options::get('general.enable_pjax', true);
        if (is_bool($value)) {
            return $value;
        }
        if (is_int($value) || is_float($value)) {
            return $value !== 0 && $value !== 0.0;
        }
        if (is_string($value)) {
            return $value === '1' || $value === 'true' || $value === 'on';
        }

        return true;
    }

    public static function relativeTime(int $timestamp): string
    {
        $diff = max(0, time() - $timestamp);
        if ($diff < 60) {
            return __('刚刚', 'doip');
        }
        if ($diff < 3600) {
            return sprintf(
                /* translators: %d: minutes */
                __('%d分钟前', 'doip'),
                (int) floor($diff / 60)
            );
        }
        if ($diff < 86400) {
            return sprintf(
                /* translators: %d: hours */
                __('%d小时前', 'doip'),
                (int) floor($diff / 3600)
            );
        }
        if ($diff < 86400 * 30) {
            return sprintf(
                /* translators: %d: days */
                __('%d天前', 'doip'),
                (int) floor($diff / 86400)
            );
        }

        $formatted = wp_date('Y年n月j日', $timestamp);

        return is_string($formatted) ? $formatted : '';
    }
}
