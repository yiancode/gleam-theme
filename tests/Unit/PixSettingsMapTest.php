<?php

declare(strict_types=1);

namespace Doip\Theme\Tests\Unit;

use Doip\Theme\Integration\PixSettingsMap;
use Doip\Theme\Support\FriendLinks;
use PHPUnit\Framework\TestCase;

final class PixSettingsMapTest extends TestCase
{
    public function testMapsDoipPixOptions(): void
    {
        $pix = [
            'nice_name' => '拾光测试站｜演示站点',
            'admin_des' => '独立创作者',
            'avatar_type' => 'custom',
            'default_avatar' => 'https://www.example.test/wp-content/uploads/2025/08/头像.jpg',
            'site_logo' => 'https://www.example.test/wp-content/uploads/2025/08/头像.jpg',
            'logo_height' => '',
            'gravatar_source' => 'geekzu',
            'site_pjax' => '1',
            'layout_set' => 'mod_third',
            'home_post_type' => 'moment',
            'topbg_banner' => '11',
            'donate_on' => '1',
            'donate_des' => '非常感谢您的鼓励和支持！',
            'donate_pic' => 'https://www.example.test/wp-content/uploads/2025/08/赞赏码.png',
            'footer_html' => '<a href="https://beian.miit.gov.cn/">粤ICP备0000000000号-2</a>',
            'sfooter_info' => [
                [
                    'sf_title' => '拾光测试站 · 交流',
                    'sf_link' => ' https://community.example.test/join',
                    'sf_img' => 'https://example.com/zs.png',
                    'sf_open_new' => '1',
                ],
                [
                    'sf_title' => '链接我',
                    'sf_link' => 'https://www.example.test/wp-content/uploads/2025/08/微信.jpg',
                    'sf_img' => 'https://example.com/icon.png',
                    'sf_open_new' => '1',
                ],
            ],
        ];
        $widget = [
            'title' => '社交信息',
            'admin_info' => [
                [
                    'ad_title' => '微信',
                    'ad_icon' => 'ri-wechat-2-fill',
                    'ad_link' => '',
                    'ad_qrcode' => 'https://example.com/wx.jpg',
                    's_btn_bg' => '#2f2f2f',
                    'ad_open_new' => '',
                ],
            ],
        ];

        $settings = PixSettingsMap::toSettings(
            $pix,
            $widget,
            static fn (int $id): ?string => $id === 11 ? 'https://cdn.example/banner.jpg' : null
        );

        self::assertSame('拾光测试站｜演示站点', $settings['general']['nice_name']);
        self::assertSame('独立创作者', $settings['general']['admin_des']);
        self::assertSame('custom', $settings['general']['avatar_type']);
        self::assertTrue($settings['general']['enable_pjax']);
        self::assertSame('geekzu', $settings['general']['gravatar_source']);
        self::assertSame(42, $settings['header']['logo_height']);
        self::assertSame('https://cdn.example/banner.jpg', $settings['header']['banner_image']);
        self::assertSame('both-sidebar', $settings['appearance']['layout_set']);
        self::assertSame('moment', $settings['appearance']['home_post_type']);
        self::assertSame('粤ICP备0000000000号-2', $settings['footer']['footer_icp']);
        self::assertTrue($settings['post']['enable_donate']);
        self::assertSame('非常感谢您的鼓励和支持！', $settings['post']['donate_des']);
        self::assertSame('https://www.example.test/wp-content/uploads/2025/08/赞赏码.png', $settings['post']['donate_image']);

        $links = FriendLinks::normalize($settings['footer']['friend_links']);
        self::assertSame('https://community.example.test/join', $links[0]['url']);
        self::assertTrue($links[1]['image']);

        $social = json_decode($settings['social']['items'], true);
        self::assertIsArray($social);
        self::assertSame('ri-wechat-2-fill', $social[0]['icon']);
        self::assertSame('https://example.com/wx.jpg', $social[0]['qrcode']);
    }

    public function testSparsePixSettingsDoNotResetExistingOptions(): void
    {
        self::assertSame([], PixSettingsMap::toSettings([]));
        self::assertSame(['general' => ['nice_name' => '拾光']], PixSettingsMap::toSettings(['nice_name' => '拾光']));
    }

    public function testLayoutNames(): void
    {
        self::assertSame('no-sidebar', PixSettingsMap::layout('mod_single'));
        self::assertSame('right-sidebar', PixSettingsMap::layout('mod_double_r'));
        self::assertSame('both-sidebar', PixSettingsMap::layout('mod_third'));
    }
}
