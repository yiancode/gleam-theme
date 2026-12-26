<?php

/**
 * Template Name: 拾光 · 落地页（无侧栏）
 */

declare(strict_types=1);

get_header();
?>
<section class="doip-landing doip-card">
    <?php
    while (have_posts()) {
        the_post(); ?>
        <h1 class="doip-single__title"><?php the_title(); ?></h1>
        <div class="doip-single__body doip-prose">
            <?php the_content(); ?>
        </div>
    <?php } ?>
</section>
<?php
get_footer();
