<?php

declare(strict_types=1);

namespace Doip\Theme\Admin\Sections;

final class MusicSection implements SectionInterface
{
    public function id(): string
    {
        return 'music';
    }

    public function title(): string
    {
        return __('音乐', 'doip');
    }

    public function description(): string
    {
        return __('底部背景音乐播放器', 'doip');
    }

    public function fields(): array
    {
        return [
            ['key' => 'enabled', 'type' => 'checkbox', 'label' => __('启用播放器', 'doip'), 'default' => false],
            ['key' => 'server', 'type' => 'select', 'label' => __('音乐源', 'doip'), 'options' => [
                'netease' => __('网易云', 'doip'),
                'tencent' => 'QQ',
                'kugou'   => __('酷狗', 'doip'),
                'kuwo'    => __('酷我', 'doip'),
            ], 'default' => 'netease'],
            ['key' => 'type', 'type' => 'select', 'label' => __('类型', 'doip'), 'options' => [
                'playlist' => __('歌单', 'doip'),
                'album'    => __('专辑', 'doip'),
                'song'     => __('单曲', 'doip'),
                'artist'   => __('艺术家', 'doip'),
            ], 'default' => 'playlist'],
            ['key' => 'id', 'type' => 'text', 'label' => __('歌单 / 歌曲 ID', 'doip'), 'description' => __('填写有权使用的歌单或歌曲 ID。留空则不显示播放器。', 'doip')],
            ['key' => 'autoplay', 'type' => 'checkbox', 'label' => __('自动播放', 'doip'), 'default' => false, 'description' => __('默认关闭。浏览器通常仍会拦截没有手势的自动播放。', 'doip')],
            ['key' => 'api_url', 'type' => 'text', 'label' => __('Meting API 地址', 'doip'), 'default' => 'https://api.i-meto.com/meting/api', 'description' => __('留空时使用 https://api.i-meto.com/meting/api 。', 'doip')],
        ];
    }
}
