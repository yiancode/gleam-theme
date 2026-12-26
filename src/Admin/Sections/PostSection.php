<?php

declare(strict_types=1);

namespace Doip\Theme\Admin\Sections;

final class PostSection implements SectionInterface
{
    public function id(): string
    {
        return 'post';
    }

    public function title(): string
    {
        return __('文章', 'doip');
    }

    public function description(): string
    {
        return __('文章流与详情页', 'doip');
    }

    public function fields(): array
    {
        return [
            ['key' => 'list_type', 'type' => 'select', 'label' => __('列表样式', 'doip'), 'options' => [
                'normal' => __('常规', 'doip'),
                'grid'   => __('网格', 'doip'),
                'card'   => __('卡片', 'doip'),
            ], 'default' => 'card'],
            ['key' => 'cat_filter', 'type' => 'textarea', 'label' => __('显示的分类 ID (逗号分隔)', 'doip')],
            ['key' => 'excerpt_length', 'type' => 'number', 'label' => __('摘要字数', 'doip'), 'default' => 120],
            ['key' => 'pagination', 'type' => 'select', 'label' => __('分页方式', 'doip'), 'options' => [
                'numeric'  => __('数字翻页', 'doip'),
                'loadmore' => __('加载更多', 'doip'),
                'infinite' => __('无限滚动', 'doip'),
            ], 'default' => 'loadmore'],
            ['key' => 'enable_donate', 'type' => 'checkbox', 'label' => __('开启打赏', 'doip'), 'default' => false],
            ['key' => 'donate_des', 'type' => 'text', 'label' => __('打赏说明', 'doip'), 'default' => '非常感谢您的鼓励和支持！'],
            ['key' => 'donate_image', 'type' => 'image_url', 'label' => __('打赏二维码', 'doip'), 'description' => __('一张赞赏码。留空则使用下面的微信 / 支付宝', 'doip')],
            ['key' => 'donate_wechat', 'type' => 'image_url', 'label' => __('微信打赏二维码', 'doip')],
            ['key' => 'donate_alipay', 'type' => 'image_url', 'label' => __('支付宝打赏二维码', 'doip')],
        ];
    }
}
