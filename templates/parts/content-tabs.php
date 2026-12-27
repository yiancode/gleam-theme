<?php

declare(strict_types=1);

/**
 * Pill tabs above the main stream: 首页 / 动态 / 文章.
 *
 * Active state derives from the current query so the active link stays
 * highlighted regardless of which page template renders the stream.
 */

use Doip\Theme\Support\ArticleArchive;

$currentPath = isset($_SERVER['REQUEST_URI']) ? (string) wp_parse_url((string) $_SERVER['REQUEST_URI'], PHP_URL_PATH) : '';

$isMomentView = is_post_type_archive('moment')
    || is_singular('moment')
    || is_tax('moment_topic')
    || (string) get_query_var('post_type') === 'moment'
    || is_page_template('page-templates/page-moment.php');

$isPostView = ArticleArchive::isCurrent()
    || is_category()
    || is_tag()
    || is_author()
    || is_date()
    || is_page_template('page-templates/page-posts.php')
    || (! $isMomentView && (is_post_type_archive('post') || (is_archive() && ! is_post_type_archive('moment'))));

$isHome = (is_front_page() || is_home()) && ! $isMomentView && ! $isPostView;

$articleUrl = ArticleArchive::url();

$momentPage = get_page_by_path('moment');
$momentUrl = $momentPage instanceof WP_Post
    ? (string) get_permalink($momentPage)
    : (string) (get_post_type_archive_link('moment') ?: home_url('/?post_type=moment'));

$tabs = [
    [
        'href'   => (string) home_url('/'),
        'icon'   => 'ri-home-4-line',
        'label'  => __('首页', 'doip'),
        'active' => $isHome,
    ],
    [
        'href'   => $momentUrl,
        'icon'   => 'ri-chat-3-line',
        'label'  => __('动态', 'doip'),
        'active' => $isMomentView,
    ],
    [
        'href'   => $articleUrl,
        'icon'   => 'ri-quill-pen-line',
        'label'  => __('文章', 'doip'),
        'active' => $isPostView,
    ],
];
?>
<nav class="doip-content-tabs" aria-label="<?php esc_attr_e('内容分类', 'doip'); ?>">
    <?php foreach ($tabs as $tab) : ?>
        <a
            class="doip-content-tab<?php echo $tab['active'] ? ' is-active' : ''; ?>"
            href="<?php echo esc_url($tab['href']); ?>"
            <?php echo $tab['active'] ? 'aria-current="page"' : ''; ?>
        >
            <i class="<?php echo esc_attr($tab['icon']); ?>" aria-hidden="true"></i>
            <span><?php echo esc_html($tab['label']); ?></span>
        </a>
    <?php endforeach; ?>
</nav>
