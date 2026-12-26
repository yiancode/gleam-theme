<?php

declare(strict_types=1);

get_header();
?>
<article class="doip-single doip-card">
    <?php
    while (have_posts()) {
        the_post();
        ?>
        <h1 class="doip-single__title"><?php the_title(); ?></h1>
        <div class="doip-single__body doip-prose">
            <?php the_content(); ?>
        </div>
        <?php
    }
?>
</article>
<?php
get_footer();
