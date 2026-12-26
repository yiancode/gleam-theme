<?php

declare(strict_types=1);

namespace Doip\Theme\Admin\Sections;

final class AdvancedSection implements SectionInterface
{
    public function id(): string
    {
        return 'advanced';
    }

    public function title(): string
    {
        return __('高级', 'doip');
    }

    public function description(): string
    {
        return __('CDN、自定义代码、性能', 'doip');
    }

    public function fields(): array
    {
        return [
            ['key' => 'qiniu_enabled', 'type' => 'checkbox', 'label' => __('启用七牛 CDN', 'doip'), 'default' => false],
            ['key' => 'qiniu_domain', 'type' => 'text', 'label' => __('七牛加速域名', 'doip')],
            ['key' => 'qiniu_origin', 'type' => 'text', 'label' => __('源站域名', 'doip')],
            ['key' => 'head_html', 'type' => 'code', 'label' => __('头部自定义 HTML', 'doip')],
            ['key' => 'footer_html', 'type' => 'code', 'label' => __('底部自定义 HTML', 'doip')],
            ['key' => 'custom_js', 'type' => 'code', 'label' => __('自定义 JS', 'doip')],
            ['key' => 'disable_big_image_threshold', 'type' => 'checkbox', 'label' => __('禁用 WordPress 大图自动缩放', 'doip'), 'default' => false],
            ['key' => 'strip_extra_image_sizes', 'type' => 'checkbox', 'label' => __('移除多余图片尺寸', 'doip'), 'default' => false],
        ];
    }
}
