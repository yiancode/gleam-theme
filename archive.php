<?php

declare(strict_types=1);

get_header();
?>
<section class="doip-archive">
    <header class="doip-archive__head">
        <?php the_archive_title('<h1>', '</h1>'); ?>
        <?php the_archive_description('<p class="doip-prose">', '</p>'); ?>
    </header>
    <?php
    if (have_posts()) {
        while (have_posts()) {
            the_post();
            \Doip\Theme\Support\View::part('parts/post-card');
        }
        the_posts_pagination();
    } else {
        printf('<p>%s</p>', esc_html__('没有内容', 'doip'));
    }
?>
</section>
<?php
get_footer();
