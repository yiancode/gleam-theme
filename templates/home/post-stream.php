<?php

declare(strict_types=1);

use Doip\Theme\Support\Options;
use Doip\Theme\Support\Pin;
use Doip\Theme\Support\View;

$listType = Options::get('post.list_type', 'card');
$listType = in_array($listType, ['card', 'grid', 'normal'], true) ? $listType : 'card';

$cats = get_categories(['hide_empty' => false, 'number' => 8]);
$paged = max(1, (int) get_query_var('paged'));
$currentCat = (string) get_query_var('category_name');
?>
<section class="doip-stream">
    <header class="doip-stream__tabs" role="tablist">
            <a
                class="doip-tab"
                aria-selected="<?php echo $currentCat === '' ? 'true' : 'false'; ?>"
                href="<?php echo esc_url(get_post_type_archive_link('post') ?: home_url('/?post_type=post')); ?>"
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
</section>
