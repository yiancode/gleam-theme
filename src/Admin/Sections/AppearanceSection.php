<?php

declare(strict_types=1);

namespace Doip\Theme\Admin\Sections;

final class AppearanceSection implements SectionInterface
{
    public function id(): string
    {
        return 'appearance';
    }

    public function title(): string
    {
        return __('外观', 'doip');
    }

    public function description(): string
    {
        return __('主题风格与布局', 'doip');
    }

    public function fields(): array
    {
        return [
            ['key' => 'theme_set', 'type' => 'select', 'label' => __('主题风格', 'doip'), 'options' => [
                'classic' => __('经典', 'doip'),
                'flat'    => __('扁平', 'doip'),
                'magazine' => __('杂志', 'doip'),
            ], 'default' => 'classic'],
            ['key' => 'theme_preset', 'type' => 'select', 'label' => __('主题色', 'doip'), 'options' => [
                'green'  => __('绿', 'doip'),
                'purple' => __('紫', 'doip'),
                'slate'  => __('墨', 'doip'),
            ], 'default' => 'green'],
            ['key' => 'default_dark_mode', 'type' => 'select', 'label' => __('默认暗色模式', 'doip'), 'options' => [
                'auto' => __('跟随系统', 'doip'),
                'off'  => __('强制关闭', 'doip'),
                'on'   => __('强制开启', 'doip'),
            ], 'default' => 'on'],
            ['key' => 'layout_set', 'type' => 'select', 'label' => __('主题布局', 'doip'), 'options' => [
                'left-sidebar'   => __('左侧栏', 'doip'),
                'right-sidebar'  => __('右侧栏', 'doip'),
                'both-sidebar'   => __('双侧栏', 'doip'),
                'no-sidebar'     => __('无侧栏', 'doip'),
                'wide-content'   => __('宽屏内容', 'doip'),
            ], 'default' => 'both-sidebar'],
            ['key' => 'layout_width', 'type' => 'select', 'label' => __('内容宽度', 'doip'), 'options' => [
                'narrow' => __('窄', 'doip'),
                'normal' => __('标准', 'doip'),
                'wide'   => __('宽', 'doip'),
            ], 'default' => 'normal'],
            ['key' => 'accent_color', 'type' => 'color', 'label' => __('强调色', 'doip'), 'default' => '#22bb6d'],
            ['key' => 'topbg_banner', 'type' => 'text', 'label' => __('顶部 Banner 文案', 'doip'), 'description' => __('展示在 Banner 区域的标语', 'doip')],
            ['key' => 'home_post_type', 'type' => 'select', 'label' => __('首页默认流', 'doip'), 'options' => [
                'moment' => __('动态流', 'doip'),
                'post'   => __('文章流', 'doip'),
            ], 'default' => 'moment'],
            ['key' => 'custom_css', 'type' => 'code', 'label' => __('自定义 CSS', 'doip')],
        ];
    }
}
