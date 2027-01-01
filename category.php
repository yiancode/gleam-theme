<?php

declare(strict_types=1);

use Doip\Theme\Support\Options;
use Doip\Theme\Support\View;

get_header();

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
$currentCat = get_queried_object();
?>
<section class="doip-stream" x-data="postFeed" data-pagination="<?php echo esc_attr((string) Options::get('post.pagination', 'loadmore')); ?>">
    <h1 style="position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0;"><?php echo esc_html($currentCat instanceof WP_Term ? $currentCat->name : __('分类', 'doip')); ?></h1>
    <div class="doip-card">
        <header class="doip-stream__tabs" role="tablist">
            <a class="doip-tab" aria-selected="false" href="<?php echo esc_url(\Doip\Theme\Support\ArticleArchive::url()); ?>">
                <?php esc_html_e('全部', 'doip'); ?>
            </a>
            <?php foreach ($cats as $cat) :
                if (! $cat instanceof WP_Term) {
                    continue;
                }
                $active = $currentCat instanceof WP_Term && $currentCat->term_id === $cat->term_id;
                ?>
                <a
                    class="doip-tab"
                    aria-selected="<?php echo $active ? 'true' : 'false'; ?>"
                    href="<?php echo esc_url(get_category_link($cat)); ?>"
                >
                    <?php echo esc_html($cat->name); ?>
                </a>
            <?php endforeach; ?>
        </header>
    </div>

    <div class="doip-stream__list doip-post-list--<?php echo esc_attr($listType); ?>">
        <?php
        if (have_posts()) {
            while (have_posts()) {
                the_post();
                View::part('parts/post-' . $listType, ['post_id' => get_the_ID()]);
            }
            echo '<nav class="doip-pagination" aria-label="' . esc_attr__('分页', 'doip') . '">';
            the_posts_pagination([
                'prev_text' => '<i class="ri-arrow-left-s-line" aria-hidden="true"></i>',
                'next_text' => '<i class="ri-arrow-right-s-line" aria-hidden="true"></i>',
            ]);
            echo '</nav>';
        } else { ?>
            <div class="doip-card doip-empty">
                <p><?php esc_html_e('这个分类下还没有文章', 'doip'); ?></p>
            </div>
        <?php } ?>
    </div>
    <button x-cloak x-show="next" type="button" class="doip-btn doip-btn--ghost" @click="more" :disabled="busy" data-post-more x-text="busy ? '加载中…' : '加载更多'"></button>
    <p role="status" x-cloak x-show="error" x-text="error"></p>
</section>
<?php
get_footer();
