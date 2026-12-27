<?php

declare(strict_types=1);

use Doip\Theme\PostType\Moment;
use Doip\Theme\Support\ArticleArchive;
use Doip\Theme\Support\View;

$momentCount = (int) wp_count_posts(Moment::SLUG)->publish;
$postCount   = (int) wp_count_posts('post')->publish;
?>
<aside class="doip-shell__left">
    <?php View::part('parts/brand'); ?>

    <nav class="doip-nav" aria-label="<?php esc_attr_e('站内导航', 'doip'); ?>">
        <?php if (has_nav_menu('left')) : ?>
        <?php wp_nav_menu(['theme_location' => 'left', 'container' => false, 'menu_class' => 'doip-custom-menu doip-custom-menu--left', 'fallback_cb' => false, 'depth' => 1]); ?>
        <?php else : ?>
        <a class="doip-nav__item" href="<?php echo esc_url(home_url('/')); ?>" <?php echo (is_front_page() || is_home()) && ! ArticleArchive::isCurrent() ? 'aria-current="page"' : ''; ?>>
            <i class="ri-home-line" aria-hidden="true"></i>
            <span><?php esc_html_e('首页', 'doip'); ?></span>
        </a>
        <a class="doip-nav__item" href="<?php echo esc_url(get_post_type_archive_link(Moment::SLUG) ?: home_url('/')); ?>" <?php echo is_post_type_archive('moment') || is_singular('moment') || is_tax('moment_topic') ? 'aria-current="page"' : ''; ?>>
            <i class="ri-chat-3-line" aria-hidden="true"></i>
            <span><?php esc_html_e('动态', 'doip'); ?></span>
        </a>
        <a class="doip-nav__item" href="<?php echo esc_url(ArticleArchive::url()); ?>" <?php echo ArticleArchive::isCurrent() ? 'aria-current="page"' : ''; ?>>
            <i class="ri-quill-pen-line" aria-hidden="true"></i>
            <span><?php esc_html_e('文章', 'doip'); ?></span>
        </a>
        <?php endif; ?>
    </nav>

    <?php View::part('parts/popular-posts', ['limit' => 6]); ?>

    <section class="doip-widget">
        <h3 class="doip-widget__title"><?php esc_html_e('站点统计', 'doip'); ?></h3>
        <div class="doip-widget__stats">
            <div class="doip-stat">
                <div class="doip-stat__label"><?php esc_html_e('文章', 'doip'); ?></div>
                <div class="doip-stat__value"><?php echo esc_html((string) $postCount); ?></div>
            </div>
            <div class="doip-stat">
                <div class="doip-stat__label"><?php esc_html_e('动态', 'doip'); ?></div>
                <div class="doip-stat__value"><?php echo esc_html((string) $momentCount); ?></div>
            </div>
        </div>
    </section>

    <?php if (is_active_sidebar('doip-sidebar-left')) : ?>
        <?php dynamic_sidebar('doip-sidebar-left'); ?>
    <?php endif; ?>
</aside>
