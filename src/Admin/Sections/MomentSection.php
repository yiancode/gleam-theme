<?php

declare(strict_types=1);

namespace Doip\Theme\Admin\Sections;

final class MomentSection implements SectionInterface
{
    public function id(): string
    {
        return 'moment';
    }

    public function title(): string
    {
        return __('动态', 'doip');
    }

    public function description(): string
    {
        return __('动态流行为与筛选', 'doip');
    }

    public function fields(): array
    {
        return [
            ['key' => 'min_length', 'type' => 'number', 'label' => __('最小字数', 'doip'), 'default' => 6],
            ['key' => 'max_length', 'type' => 'number', 'label' => __('最大字数', 'doip'), 'default' => 2000],
            ['key' => 'max_gallery', 'type' => 'number', 'label' => __('单条最多图片数', 'doip'), 'default' => 9],
            ['key' => 'max_upload_mb', 'type' => 'number', 'label' => __('单张图片最大 (MB)', 'doip'), 'default' => 5],
            ['key' => 'cat_filter', 'type' => 'textarea', 'label' => __('显示的话题 ID (逗号分隔)', 'doip')],
            ['key' => 'default_cat', 'type' => 'text', 'label' => __('默认话题 slug', 'doip')],
            ['key' => 'page_size', 'type' => 'number', 'label' => __('每页数量', 'doip'), 'default' => 10],
            ['key' => 'link_previews', 'type' => 'checkbox', 'label' => __('抓取外部链接预览', 'doip'), 'default' => false, 'description' => __('启用后服务器会读取目标网址，访客可能加载外站封面。', 'doip')],
            ['key' => 'external_embeds', 'type' => 'checkbox', 'label' => __('允许外部音视频播放器', 'doip'), 'default' => false, 'description' => __('启用后访客浏览器会连接音视频平台，关闭时只显示链接。', 'doip')],
            ['key' => 'read_more_op', 'type' => 'checkbox', 'label' => __('启用「阅读更多」截断', 'doip'), 'default' => true],
            ['key' => 'read_more_num', 'type' => 'number', 'label' => __('截断字数', 'doip'), 'default' => 200],
        ];
    }
}
