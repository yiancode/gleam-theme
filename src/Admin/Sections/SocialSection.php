<?php

declare(strict_types=1);

namespace Doip\Theme\Admin\Sections;

final class SocialSection implements SectionInterface
{
    public function id(): string
    {
        return 'social';
    }

    public function title(): string
    {
        return __('社交信息', 'doip');
    }

    public function description(): string
    {
        return __('右侧栏社交图标。每个项支持自定义背景色、图标或图片，可作为链接或弹出二维码。', 'doip');
    }

    public function fields(): array
    {
        return [
            ['key' => 'widget_title', 'type' => 'text', 'label' => __('卡片标题', 'doip'), 'default' => __('社交信息', 'doip')],
            [
                'key'   => 'items',
                'type'  => 'textarea',
                'label' => __('社交项 (JSON 数组)', 'doip'),
                'help'  => __(
                    '每项字段：label, icon (兼容的 ri-* 类名或图片 URL), link, qrcode (二维码图片 URL，可选), bg (背景色，可选)。' .
                    '示例：[{"label":"微信","icon":"ri-wechat-line","qrcode":"https://...","bg":"#1aad19"}]',
                    'doip'
                ),
            ],
        ];
    }
}
