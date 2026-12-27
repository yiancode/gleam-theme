<?php

declare(strict_types=1);

use Doip\Theme\Support\ArticleArchive;
use Doip\Theme\Support\Footer;
use Doip\Theme\Support\Options;
use Doip\Theme\Support\View;

?>
        </main>
        <?php View::part('parts/music-player'); ?>
    </section>
    <?php View::part('parts/sidebar-right'); ?>
</div>

<?php View::part('modals/create-moment'); ?>
<?php View::part('parts/message-inbox'); ?>
<?php View::part('parts/login-modal'); ?>
<?php View::part('parts/links-modal'); ?>
<?php View::part('modals/search-modal'); ?>
<div class="doip-fab">
    <button type="button" class="doip-fab__btn" aria-label="<?php esc_attr_e('回到顶部', 'doip'); ?>" onclick="window.scrollTo({top:0,behavior:'smooth'})">
        <i class="ri-arrow-up-line" aria-hidden="true"></i>
    </button>
    <button type="button" class="doip-fab__btn doip-fab__btn--theme" x-data @click="$store.theme.toggle()" aria-label="<?php esc_attr_e('切换暗色', 'doip'); ?>">
        <i class="ri-contrast-2-line" aria-hidden="true"></i>
    </button>
</div>

<footer class="doip-footer">
    <?php if (has_nav_menu('footer')) {
        wp_nav_menu(['theme_location' => 'footer', 'container' => false, 'menu_class' => 'doip-custom-menu doip-custom-menu--footer', 'fallback_cb' => false, 'depth' => 1]);
    } ?>
    <?php View::part('parts/friend-links'); ?>
    <div class="doip-footer__legal">
    <?php
    $copy = Options::get('footer.footer_copyright');
if (is_string($copy) && $copy !== '') {
    echo '<p>' . esc_html($copy) . '</p>';
} else {
    printf('<p>&copy; %s %s</p>', esc_html((string) date('Y')), esc_html(get_bloginfo('name')));
}
$icp = Options::get('footer.footer_icp');
if (is_string($icp) && $icp !== '') {
    echo Footer::icpMarkup($icp);
}
$extra = Options::get('footer.footer_extra_html');
if (is_string($extra) && $extra !== '') {
    echo wp_kses_post($extra);
}
$footerHtml = Options::get('advanced.footer_html');
if (is_string($footerHtml) && $footerHtml !== '') {
    echo wp_kses_post($footerHtml);
}
?>
    </div>
</footer>

<nav class="doip-mobile-nav" aria-label="<?php esc_attr_e('移动端导航', 'doip'); ?>">
    <?php if (has_nav_menu('mobile')) : ?>
        <?php wp_nav_menu(['theme_location' => 'mobile', 'container' => false, 'menu_class' => 'doip-custom-menu doip-custom-menu--mobile', 'fallback_cb' => false, 'depth' => 1]); ?>
        <?php else : ?>
        <a class="doip-mobile-nav__item" href="<?php echo esc_url(home_url('/')); ?>" <?php echo (is_front_page() || is_home()) && ! ArticleArchive::isCurrent() ? 'aria-current="page"' : ''; ?>>
        <i class="ri-home-line" aria-hidden="true"></i>
        <span><?php esc_html_e('首页', 'doip'); ?></span>
    </a>
    <a class="doip-mobile-nav__item" href="<?php echo esc_url(get_post_type_archive_link('moment') ?: home_url('/?post_type=moment')); ?>" <?php echo (is_post_type_archive('moment') || is_singular('moment') || is_tax('moment_topic')) ? 'aria-current="page"' : ''; ?>>
        <i class="ri-chat-3-line" aria-hidden="true"></i>
        <span><?php esc_html_e('动态', 'doip'); ?></span>
    </a>
    <a class="doip-mobile-nav__item" href="<?php echo esc_url(ArticleArchive::url()); ?>" <?php echo ArticleArchive::isCurrent() ? 'aria-current="page"' : ''; ?>>
        <i class="ri-quill-pen-line" aria-hidden="true"></i>
        <span><?php esc_html_e('文章', 'doip'); ?></span>
    </a>
        <?php endif; ?>
    <button type="button" class="doip-mobile-nav__item" x-data @click="$store.theme.toggle()">
        <i class="ri-contrast-2-line" aria-hidden="true"></i>
        <span x-text="$store.theme.isDark() ? '开灯' : '关灯'"><?php esc_html_e('开灯', 'doip'); ?></span>
    </button>
</nav>

<?php wp_footer(); ?>
</body>
</html>
