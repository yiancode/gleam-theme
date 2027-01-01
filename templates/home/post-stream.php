<?php

declare(strict_types=1);

use Doip\Theme\Support\Options;
use Doip\Theme\Support\Pin;
use Doip\Theme\Support\View;

$listType = Options::get('post.list_type', 'card');
$listType = in_array($listType, ['card', 'grid', 'normal'], true) ? $listType : 'card';

$categoryIds = Options::termIds('post');
$cats = get_categories([
    'hide_empty' => $categoryIds === [],
    'include'    => $categoryIds,
    'orderby'    => $categoryIds !== [] ? 'include' : 'count',
    'order'      => $categoryIds !== [] ? 'ASC' : 'DESC',
    'number'     => $categoryIds === [] ? 8 : 0,
]);
$paged = max(1, (int) get_query_var('paged'), (int) get_query_var('page'), (int) get_query_var('gleam_page'));
$currentCat = (string) get_query_var('category_name');
$siteName = trim((string) get_bloginfo('name'));
$streamHeading = $siteName !== ''
    ? sprintf(/* translators: %s: site name */ __('%s文章', 'doip'), $siteName)
    : __('文章', 'doip');
$streamHeadingTag = (is_front_page() || is_home()) ? 'h2' : 'h1';
?>
<section class="doip-stream" x-data="postFeed" data-pagination="<?php echo esc_attr((string) Options::get('post.pagination', 'loadmore')); ?>">
    <<?php echo $streamHeadingTag; ?> style="position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0;"><?php echo esc_html($streamHeading); ?></<?php echo $streamHeadingTag; ?>>
    <header class="doip-stream__tabs" role="tablist">
            <a
                class="doip-tab"
                aria-selected="<?php echo $currentCat === '' ? 'true' : 'false'; ?>"
                href="<?php echo esc_url(\Doip\Theme\Support\ArticleArchive::url()); ?>"
            ><?php esc_html_e('全部', 'doip'); ?></a>
            <?php foreach ($cats as $cat) :
                if (! $cat instanceof WP_Term) {
                    continue;
                } ?>
                <a
                    class="doip-tab"
                    aria-selected="<?php echo $currentCat === $cat->slug ? 'true' : 'false'; ?>"
                    href="<?php echo esc_url(get_category_link($cat)); ?>"
                >
                    <?php echo esc_html($cat->name); ?>
                </a>
            <?php endforeach; ?>
    </header>

    <div class="doip-stream__list doip-post-list--<?php echo esc_attr($listType); ?>">
        <?php
        $perPage = 10;
$result = Pin::posts($paged, $perPage);
if ($result['posts'] !== []) {
    global $post;
    foreach ($result['posts'] as $post) {
        setup_postdata($post);
        View::part('parts/post-' . $listType, ['post_id' => (int) $post->ID]);
    }
    wp_reset_postdata();
} else { ?>
            <div class="doip-card doip-empty">
                <i class="ri-quill-pen-line" aria-hidden="true" style="font-size:2.2rem;display:block;margin-bottom:.5rem;opacity:.5;"></i>
                <p><?php esc_html_e('还没有文章', 'doip'); ?></p>
            </div>
        <?php }

$pages = (int) ceil($result['total'] / $perPage);
if ($pages > 1) {
    echo '<nav class="doip-pagination" aria-label="' . esc_attr__('分页', 'doip') . '">';
    echo paginate_links([
        'base'      => str_replace('999999999', '%#%', add_query_arg('gleam_page', '999999999', remove_query_arg('gleam_page'))),
        'format'    => '',
        'total'     => $pages,
        'current'   => $paged,
        'prev_text' => '<i class="ri-arrow-left-s-line" aria-hidden="true"></i>',
        'next_text' => '<i class="ri-arrow-right-s-line" aria-hidden="true"></i>',
        'mid_size'  => 2,
    ]);
    echo '</nav>';
}
?>
    </div>
    <button x-cloak x-show="next" type="button" class="doip-btn doip-btn--ghost" @click="more" :disabled="busy" data-post-more x-text="busy ? '加载中…' : '加载更多'"></button>
    <p role="status" x-cloak x-show="error" x-text="error"></p>
</section>
