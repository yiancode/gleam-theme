<?php

declare(strict_types=1);

namespace Doip\Theme\Admin\Sections;

final class FooterSection implements SectionInterface
{
    public function id(): string
    {
        return 'footer';
    }

    public function title(): string
    {
        return __('页脚', 'doip');
    }

    public function description(): string
    {
        return __('页脚信息与移动端导航', 'doip');
    }

    public function fields(): array
    {
        return [
            ['key' => 'footer_copyright', 'type' => 'text', 'label' => __('版权信息', 'doip')],
            ['key' => 'footer_icp', 'type' => 'text', 'label' => __('ICP 备案号', 'doip')],
            ['key' => 'footer_beian', 'type' => 'text', 'label' => __('公安备案号', 'doip')],
            ['key' => 'footer_extra_html', 'type' => 'code', 'label' => __('自定义 HTML', 'doip')],
            ['key' => 'friend_links', 'type' => 'textarea', 'label' => __('页脚链接条', 'doip'), 'description' => __('JSON：{label,url,icon,open_new}。显示在每个前台页面的页脚。url 为图片时点击弹出，不跳转。也接受 Pix 的 sf_title/sf_link/sf_img/sf_open_new。', 'doip')],
            ['key' => 'mobile_nav_left', 'type' => 'textarea', 'label' => __('移动端左侧导航 (JSON)', 'doip')],
            ['key' => 'mobile_nav_right', 'type' => 'textarea', 'label' => __('移动端右侧导航 (JSON)', 'doip')],
        ];
    }
}
