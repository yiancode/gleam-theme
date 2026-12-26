<?php

declare(strict_types=1);

namespace Doip\Theme\Admin\Sections;

final class GeneralSection implements SectionInterface
{
    public function id(): string
    {
        return 'general';
    }

    public function title(): string
    {
        return __('常规', 'doip');
    }

    public function description(): string
    {
        return __('站点通用设置', 'doip');
    }

    public function fields(): array
    {
        return [
            ['key' => 'favicon', 'type' => 'image_url', 'label' => __('Favicon', 'doip')],
            ['key' => 'enable_pjax', 'type' => 'checkbox', 'label' => __('启用 PJAX 局部刷新', 'doip'), 'default' => true],
            ['key' => 'custom_fonts', 'type' => 'text', 'label' => __('自定义字体链接', 'doip'), 'description' => __('引入第三方 Web Font 的 CSS URL', 'doip')],
            ['key' => 'article_page_id', 'type' => 'number', 'label' => __('文章列表页 ID', 'doip'), 'default' => 0, 'description' => __('填入已发布且使用「拾光 · 文章列表」模板的页面 ID。填 0 时按 article 别名查找。', 'doip')],
            ['key' => 'owner_id', 'type' => 'number', 'label' => __('站长用户 ID', 'doip'), 'default' => 0, 'description' => __('填 0 时按站点管理邮箱寻找对应用户。找不到时使用本地占位头像。', 'doip')],
            ['key' => 'remote_quotes', 'type' => 'checkbox', 'label' => __('一言在线刷新', 'doip'), 'default' => false, 'description' => __('访客点击换一句时连接一言。', 'doip')],
            ['key' => 'gravatar_source', 'type' => 'select', 'label' => __('Gravatar 源', 'doip'), 'options' => [
                'local'    => __('仅本地占位头像', 'doip'),
                'cravatar' => 'cravatar.cn',
                'loli'     => 'gravatar.loli.net',
                'geekzu'   => 'sdn.geekzu.org',
                'official' => 'secure.gravatar.com',
            ], 'default' => 'local'],
            ['key' => 'nice_name', 'type' => 'text', 'label' => __('博主自定义昵称', 'doip')],
            ['key' => 'admin_des', 'type' => 'text', 'label' => __('博主简介', 'doip')],
            ['key' => 'avatar_type', 'type' => 'select', 'label' => __('博主头像源', 'doip'), 'options' => [
                'gravatar' => __('Gravatar 头像', 'doip'),
                'custom'   => __('自定义头像', 'doip'),
            ], 'default' => 'gravatar'],
            ['key' => 'avatar_custom', 'type' => 'image_url', 'label' => __('自定义头像 URL', 'doip')],
            ['key' => 'def_thum', 'type' => 'image_url', 'label' => __('默认缩略图', 'doip'), 'description' => __('文章无特色图时的占位图', 'doip')],
            ['key' => 'column_show', 'type' => 'text', 'label' => __('专题页显示分类 ID', 'doip'), 'description' => __('多个 ID 用英文逗号分隔', 'doip')],
            ['key' => 'linkscat_show', 'type' => 'text', 'label' => __('友链页显示分类 ID', 'doip'), 'description' => __('多个 ID 用英文逗号分隔', 'doip')],
            ['key' => 'seo_keywords', 'type' => 'text', 'label' => __('站点关键词', 'doip')],
            ['key' => 'seo_description', 'type' => 'textarea', 'label' => __('站点描述', 'doip')],
        ];
    }
}
