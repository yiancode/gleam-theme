<?php

declare(strict_types=1);

use Doip\Theme\Support\Options;
use Doip\Theme\Support\View;

$currentUser = wp_get_current_user();
$logo = Options::get('header.site_logo');
$searchType = (string) get_query_var('post_type');
$searchType = in_array($searchType, ['post', 'moment'], true) ? $searchType : 'post';
$searchTypeLabel = $searchType === 'moment' ? __('动态', 'doip') : __('文章', 'doip');
$isModalSearch = Options::get('header.search_style', 'inline') === 'modal';
?>
<div class="doip-topbar" x-data="header" @keydown.escape.window="menuOpen = false">
    <div class="doip-topbar__brand">
        <?php View::part('parts/brand'); ?>
    </div>
    <div class="doip-topbar__menu-wrap<?php echo Options::get('header.top_nav_on_web', true) ? '' : ' doip-hide-web'; ?><?php echo Options::get('header.top_nav_on_m', true) ? '' : ' doip-hide-mobile'; ?>" @click.outside="menuOpen = false">
        <button
            type="button"
            class="doip-topbar__menu-btn"
            :class="{ 'is-active': menuOpen }"
            :aria-expanded="menuOpen"
            aria-label="<?php esc_attr_e('菜单', 'doip'); ?>"
            @click="toggleMenu"
        >
            <i class="ri-menu-line" aria-hidden="true"></i>
        </button>
        <div
            class="doip-topbar__menu-pop"
            x-show="menuOpen"
            x-cloak
            x-transition.opacity.duration.150ms
        >
            <?php if (has_nav_menu('primary')) {
                wp_nav_menu(['theme_location' => 'primary', 'container' => false, 'menu_class' => 'doip-custom-menu doip-custom-menu--primary', 'fallback_cb' => false, 'depth' => 1]);
            } else {
                View::part('parts/content-tabs');
            } ?>
        </div>
    </div>

        <button
            type="button"
            class="doip-topbar__search-trigger<?php echo $isModalSearch ? '' : ' doip-topbar__search-trigger--compact'; ?>"
            @click="openSearch"
            aria-label="<?php esc_attr_e('搜索', 'doip'); ?>"
        >
            <i class="ri-search-line" aria-hidden="true"></i>
            <span class="doip-topbar__search-trigger-text"><?php esc_html_e('搜索', 'doip'); ?></span>
        </button>
    <?php if (! $isModalSearch) : ?>
        <form class="doip-topbar__search" role="search" action="<?php echo esc_url(home_url('/')); ?>" method="get">
            <div
                class="doip-topbar__search-select"
                x-data="{ open: false, type: '<?php echo esc_js($searchType); ?>', label: '<?php echo esc_js($searchTypeLabel); ?>' }"
                @click.outside="open = false"
            >
                <button
                    type="button"
                    class="doip-topbar__search-label"
                    @click="open = !open"
                    :aria-expanded="open"
                >
                    <span x-text="label"></span>
                    <i class="ri-arrow-down-s-line" aria-hidden="true"></i>
                </button>
                <input type="hidden" name="post_type" :value="type" />
                <ul
                    class="doip-topbar__search-menu"
                    x-show="open"
                    x-cloak
                    x-transition
                >
                    <li>
                        <button type="button" @click="type='post'; label='<?php echo esc_js(__('文章', 'doip')); ?>'; open=false"><?php esc_html_e('文章', 'doip'); ?></button>
                    </li>
                    <li>
                        <button type="button" @click="type='moment'; label='<?php echo esc_js(__('动态', 'doip')); ?>'; open=false"><?php esc_html_e('动态', 'doip'); ?></button>
                    </li>
                </ul>
            </div>
            <input type="search" name="s" placeholder="<?php esc_attr_e('搜索', 'doip'); ?>" value="<?php echo esc_attr(get_search_query()); ?>" aria-label="<?php esc_attr_e('搜索', 'doip'); ?>" />
            <button type="submit" class="doip-topbar__tool" aria-label="<?php esc_attr_e('提交搜索', 'doip'); ?>">
                <i class="ri-search-line" aria-hidden="true"></i>
            </button>
        </form>
    <?php endif; ?>

    <?php View::part('parts/topbar-tools', ['compact' => true]); ?>
</div>
