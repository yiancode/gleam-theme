<?php

declare(strict_types=1);

use Doip\Theme\Support\Options;
use Doip\Theme\Support\View;

get_header();

$listType = Options::get('post.list_type', 'card');
$listType = in_array($listType, ['card', 'grid', 'normal'], true) ? $listType : 'card';
?>
<section class="doip-stream">
    <header class="doip-archive-head doip-card">
        <h1><?php single_tag_title('#'); ?></h1>
        <?php the_archive_description('<p class="doip-prose">', '</p>'); ?>
    </header>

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
                <p><?php esc_html_e('这个标签下还没有内容', 'doip'); ?></p>
            </div>
        <?php } ?>
    </div>
</section>
<?php
get_footer();
