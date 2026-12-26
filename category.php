<?php

declare(strict_types=1);

use Doip\Theme\Support\Options;
use Doip\Theme\Support\View;

get_header();

$listType = Options::get('post.list_type', 'card');
$listType = in_array($listType, ['card', 'grid', 'normal'], true) ? $listType : 'card';

$cats = get_categories(['hide_empty' => false, 'number' => 8]);
$currentCat = get_queried_object();
?>
<section class="doip-stream">
    <div class="doip-card">
        <header class="doip-stream__tabs" role="tablist">
            <a class="doip-tab" aria-selected="false" href="<?php echo esc_url(get_post_type_archive_link('post') ?: home_url('/')); ?>">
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
</section>
<?php
get_footer();
