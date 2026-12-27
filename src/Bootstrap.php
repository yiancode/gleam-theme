<?php

declare(strict_types=1);

namespace Doip\Theme;

use Doip\Theme\Admin\Backup;
use Doip\Theme\Admin\Customizer;
use Doip\Theme\Admin\MetaBox\MomentMeta;
use Doip\Theme\Admin\SettingsPage;
use Doip\Theme\Ajax\Router as AjaxRouter;
use Doip\Theme\Integration\Perf;
use Doip\Theme\Integration\QiniuCdn;
use Doip\Theme\Integration\SeoMeta;
use Doip\Theme\Integration\ServerChan;
use Doip\Theme\Mail\CommentNotice;
use Doip\Theme\Mail\Mailer;
use Doip\Theme\PostType\Moment;
use Doip\Theme\PostType\MomentTopic;
use Doip\Theme\Rest\MusicApi;
use Doip\Theme\Support\Assets;
use Doip\Theme\Support\AuthCookies;
use Doip\Theme\Support\Avatar;
use Doip\Theme\Support\Pin;
use Doip\Theme\Widget\PostsShow as PostsShowWidget;
use Doip\Theme\Widget\Profile as ProfileWidget;
use Doip\Theme\Widget\Social as SocialWidget;

final class Bootstrap
{
    private static bool $booted = false;

    public static function boot(): void
    {
        if (self::$booted) {
            return;
        }
        self::$booted = true;

        AuthCookies::honorForwardedHttps();
        AuthCookies::register();
        Pin::register();

        add_action('after_setup_theme', [self::class, 'registerThemeSupport']);
        add_action('after_setup_theme', [self::class, 'loadTextDomain']);
        add_action('widgets_init', [self::class, 'registerSidebars']);
        add_action('init', [Moment::class, 'register']);
        add_action('init', [MomentTopic::class, 'register']);
        add_action('init', [Moment::class, 'registerMeta']);
        add_filter('query_vars', static fn (array $vars): array => array_merge($vars, ['gleam_page']));
        add_filter('the_content', [self::class, 'healMomentContent'], 7);
        add_action('init', [MomentTopic::class, 'seedDefaultTerms'], 20);
        add_action('rest_api_init', [MusicApi::class, 'register']);
        add_action('wp_enqueue_scripts', [Assets::class, 'enqueueFrontend']);
        add_action('admin_enqueue_scripts', [Assets::class, 'enqueueAdmin']);
        add_action('admin_menu', [SettingsPage::class, 'register']);
        add_action('admin_init', [SettingsPage::class, 'registerSettings']);
        add_action('customize_register', [Customizer::class, 'register']);
        add_action('add_meta_boxes', [MomentMeta::class, 'register']);
        add_action('save_post_moment', [MomentMeta::class, 'save'], 10, 2);
        add_filter('post_row_actions', [MomentMeta::class, 'rowActions'], 10, 2);
        add_action('admin_post_doip_toggle_moment_pin', [MomentMeta::class, 'handleToggle']);
        add_action('widgets_init', [ProfileWidget::class, 'registerSelf']);
        add_action('widgets_init', [SocialWidget::class, 'registerSelf']);
        add_action('widgets_init', [PostsShowWidget::class, 'registerSelf']);

        add_action('after_switch_theme', [self::class, 'refreshPermalinks']);

        add_action('admin_post_gleam_create_article', [SettingsPage::class, 'createArticlePage']);
        Backup::register();
        AjaxRouter::register();
        Avatar::register();
        Mailer::register();
        CommentNotice::register();
        ServerChan::register();
        SeoMeta::register();
        QiniuCdn::register();
        Perf::register();
    }

    public static function refreshPermalinks(): void
    {
        // Core runs this after init, with both the content type and taxonomy registered.
        flush_rewrite_rules(false);
    }

    public static function registerThemeSupport(): void
    {
        add_theme_support('title-tag');
        add_theme_support('post-thumbnails');
        add_theme_support('automatic-feed-links');
        add_theme_support('html5', [
            'search-form',
            'comment-form',
            'comment-list',
            'gallery',
            'caption',
            'script',
            'style',
        ]);
        add_theme_support('customize-selective-refresh-widgets');
        add_theme_support('align-wide');

        register_nav_menus([
            'primary' => __('主导航', 'doip'),
            'left'    => __('左侧侧栏导航', 'doip'),
            'mobile'  => __('移动端导航', 'doip'),
            'footer'  => __('页脚导航', 'doip'),
        ]);

        add_image_size('doip-moment-thumb', 720, 720, false);
        add_image_size('doip-post-card', 960, 540, true);
    }

    public static function loadTextDomain(): void
    {
        load_theme_textdomain('doip', DOIP_THEME_DIR . '/languages');
    }

    public static function healMomentContent(string $content): string
    {
        if (get_post_type() !== Moment::SLUG) {
            return $content;
        }
        return Moment::healContent($content);
    }

    public static function registerSidebars(): void
    {
        register_sidebar([
            'name'          => __('左侧边栏', 'doip'),
            'id'            => 'doip-sidebar-left',
            'description'   => __('显示在左侧的 widget 区域', 'doip'),
            'before_widget' => '<section id="%1$s" class="doip-widget %2$s">',
            'after_widget'  => '</section>',
            'before_title'  => '<h3 class="doip-widget__title">',
            'after_title'   => '</h3>',
        ]);
        register_sidebar([
            'name'          => __('右侧边栏', 'doip'),
            'id'            => 'doip-sidebar-right',
            'description'   => __('显示在右侧的 widget 区域', 'doip'),
            'before_widget' => '<section id="%1$s" class="doip-widget %2$s">',
            'after_widget'  => '</section>',
            'before_title'  => '<h3 class="doip-widget__title">',
            'after_title'   => '</h3>',
        ]);
    }
}
