<?php

declare(strict_types=1);

namespace Doip\Theme\Support;

final class Footer
{
    public const ICP_URL = 'https://beian.miit.gov.cn/';

    /**
     * ICP filing number as a link to the MIIT registry.
     * Stored values are plain text; any markup pasted into the option is stripped.
     */
    public static function icpMarkup(string $number): string
    {
        $text = trim(wp_strip_all_tags($number));
        if ($text === '') {
            return '';
        }

        return sprintf(
            '<p class="doip-footer__icp"><a href="%s" target="_blank" rel="noopener noreferrer">%s</a></p>',
            esc_url(self::ICP_URL),
            esc_html($text)
        );
    }
}
