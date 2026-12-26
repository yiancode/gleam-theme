<?php

declare(strict_types=1);

namespace Doip\Theme\Admin\Sections;

final class HeaderSection implements SectionInterface
{
    public function id(): string
    {
        return 'header';
    }

    public function title(): string
    {
        return __('顶部', 'doip');
    }

    public function description(): string
    {
        return __('站点 Logo 与顶部工具栏', 'doip');
    }

    public function fields(): array
    {
        return [
            ['key' => 'site_logo', 'type' => 'image_url', 'label' => __('常规 Logo', 'doip')],
            ['key' => 'site_logo_square', 'type' => 'image_url', 'label' => __('方形 Logo', 'doip')],
            ['key' => 'site_logo_mobile', 'type' => 'image_url', 'label' => __('移动端 Logo', 'doip')],
            ['key' => 'logo_height', 'type' => 'number', 'label' => __('Logo 高度 (px)', 'doip'), 'default' => 32],
            ['key' => 'banner_image', 'type' => 'image_url', 'label' => __('顶部 Banner 图', 'doip'), 'description' => __('单张 Banner；若下方填了多图列表则作为兜底', 'doip')],
            ['key' => 'banner_images', 'type' => 'textarea', 'label' => __('随机 Banner 图列表', 'doip'), 'description' => __('每行一个图片 URL，每次访问随机展示一张；留空则用上方单图', 'doip')],
            ['key' => 'banner_link', 'type' => 'text', 'label' => __('Banner 链接', 'doip'), 'description' => __('填写后点击 Banner 跳转该地址', 'doip')],
            ['key' => 'banner_alt', 'type' => 'text', 'label' => __('Banner 替代文字', 'doip')],
            ['key' => 'search_style', 'type' => 'select', 'label' => __('搜索框样式', 'doip'), 'options' => [
                'inline' => __('内联', 'doip'),
                'modal'  => __('弹窗', 'doip'),
            ], 'default' => 'inline'],
            ['key' => 'show_notify_bell', 'type' => 'checkbox', 'label' => __('显示消息铃铛', 'doip'), 'default' => true],
            ['key' => 'top_nav_on_web', 'type' => 'checkbox', 'label' => __('Web 端显示顶部菜单', 'doip'), 'default' => true],
            ['key' => 'top_nav_on_m', 'type' => 'checkbox', 'label' => __('移动端显示顶部菜单', 'doip'), 'default' => true],
        ];
    }
}
